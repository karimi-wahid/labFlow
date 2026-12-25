<?php

use App\Exceptions\Tenancy\CrossTenantWriteException;
use App\Exceptions\Tenancy\TenantNotResolvedException;
use App\Models\AuditLog;
use App\Models\LabTest;
use App\Models\Patient;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Route;

test('audit logger records the tenant, authenticated user, subject, event, description, properties, ip, and timestamp', function () {
    $tenant = Tenant::factory()->create();
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $patient = TenantContext::run($tenant, fn () => Patient::factory()->create());

    $this->actingAs($user);
    Context::addHidden(AuditLogger::CONTEXT_IP_KEY, '198.51.100.24');

    $log = TenantContext::run($tenant, fn () => app(AuditLogger::class)->log(
        'patient.updated',
        $patient,
        'Patient demographics updated.',
        ['old' => ['phone' => '0700000000'], 'new' => ['phone' => '0711111111']],
    ));

    TenantContext::run($tenant, function () use ($log, $tenant, $user, $patient): void {
        $stored = AuditLog::query()->findOrFail($log->id);

        expect($stored->tenant_id)->toBe($tenant->id)
            ->and($stored->user_id)->toBe($user->id)
            ->and($stored->event)->toBe('patient.updated')
            ->and($stored->subject_type)->toBe('patient')
            ->and($stored->subject_id)->toBe($patient->id)
            ->and($stored->description)->toBe('Patient demographics updated.')
            ->and($stored->properties)->toBe([
                'old' => ['phone' => '0700000000'],
                'new' => ['phone' => '0711111111'],
            ])
            ->and($stored->ip)->toBe('198.51.100.24')
            ->and($stored->created_at)->not->toBeNull();

        expect($stored->user?->is($user))->toBeTrue()
            ->and($stored->subject?->is($patient))->toBeTrue();
    });
});

test('audit logger records the client ip of the web request', function () {
    $tenant = Tenant::factory()->create();
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    Route::middleware('web')->post('/_test/audit', function () {
        app(AuditLogger::class)->log('record.checked');

        return response()->noContent();
    });

    $this->actingAs($user)
        ->withServerVariables(['REMOTE_ADDR' => '198.51.100.77'])
        ->post('/_test/audit')
        ->assertNoContent();

    $ip = TenantContext::run($tenant, fn () => AuditLog::query()->sole()->ip);

    expect($ip)->toBe('198.51.100.77');
});

test('audit logger records no ip outside a web request', function () {
    $tenant = Tenant::factory()->create();

    $log = TenantContext::run($tenant, fn () => app(AuditLogger::class)->log('record.checked'));

    expect($log->ip)->toBeNull();
});

test('audit logger records an explicit actor and accepts the active tenant as the subject', function () {
    $tenant = Tenant::factory()->create();
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $log = TenantContext::run($tenant, fn () => app(AuditLogger::class)->log(
        'plan.changed',
        $tenant,
        'Plan changed.',
        ['from' => 'basic', 'to' => 'standard'],
        $user,
        '203.0.113.8',
    ));

    expect($log->tenant_id)->toBe($tenant->id)
        ->and($log->user_id)->toBe($user->id)
        ->and($log->subject_type)->toBe('tenant')
        ->and($log->subject_id)->toBe($tenant->id)
        ->and($log->ip)->toBe('203.0.113.8');
});

test('audit logger records a platform administrator acting on a laboratory', function () {
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->platformAdmin()->create();

    $log = TenantContext::run($tenant, fn () => app(AuditLogger::class)->log('tenant.suspended', $tenant, actor: $admin));

    expect($log->user_id)->toBe($admin->id);
});

test('audit logger trims the event name and stores empty properties as an empty array', function () {
    $tenant = Tenant::factory()->create();

    $log = TenantContext::run($tenant, fn () => app(AuditLogger::class)->log('  record.checked  '));

    expect($log->event)->toBe('record.checked')
        ->and($log->properties)->toBe([])
        ->and($log->subject_type)->toBeNull()
        ->and($log->subject_id)->toBeNull();
});

test('audit logger accepts an event name at the maximum length', function () {
    $tenant = Tenant::factory()->create();
    $event = str_repeat('a', AuditLogger::MAX_EVENT_LENGTH);

    $log = TenantContext::run($tenant, fn () => app(AuditLogger::class)->log($event));

    expect($log->event)->toBe($event);
});

test('audit logger requires an active tenant context', function () {
    expect(fn () => app(AuditLogger::class)->log('record.changed'))
        ->toThrow(TenantNotResolvedException::class);

    $this->assertDatabaseCount('audit_logs', 0);
});

test('audit logger rejects invalid event names and unsaved subjects', function (Closure $log) {
    $tenant = Tenant::factory()->create();

    expect(fn () => TenantContext::run($tenant, fn () => $log(app(AuditLogger::class))))
        ->toThrow(InvalidArgumentException::class);

    $this->assertDatabaseCount('audit_logs', 0);
})->with([
    'blank event' => [fn (AuditLogger $logger) => $logger->log('   ')],
    'event over the column length' => [fn (AuditLogger $logger) => $logger->log(str_repeat('a', AuditLogger::MAX_EVENT_LENGTH + 1))],
    'unsaved subject' => [fn (AuditLogger $logger) => $logger->log('patient.created', Patient::factory()->make())],
]);

test('audit logger rejects a subject from another tenant', function () {
    $tenantA = Tenant::factory()->create();
    $tenantB = Tenant::factory()->create();
    $patientB = TenantContext::run($tenantB, fn () => Patient::factory()->create());

    expect(fn () => TenantContext::run($tenantA, fn () => app(AuditLogger::class)->log(
        'patient.updated',
        $patientB,
    )))->toThrow(CrossTenantWriteException::class);

    $this->assertDatabaseCount('audit_logs', 0);
});

test('audit logger rejects another tenant as the subject', function () {
    $tenantA = Tenant::factory()->create();
    $tenantB = Tenant::factory()->create();

    expect(fn () => TenantContext::run($tenantA, fn () => app(AuditLogger::class)->log(
        'plan.changed',
        $tenantB,
    )))->toThrow(CrossTenantWriteException::class);

    $this->assertDatabaseCount('audit_logs', 0);
});

test('audit logger rejects an explicit actor from another tenant', function () {
    $tenantA = Tenant::factory()->create();
    $tenantB = Tenant::factory()->create();
    $userB = User::factory()->create(['tenant_id' => $tenantB->id]);

    expect(fn () => TenantContext::run($tenantA, fn () => app(AuditLogger::class)->log(
        'record.changed',
        actor: $userB,
    )))->toThrow(CrossTenantWriteException::class);

    $this->assertDatabaseCount('audit_logs', 0);
});

test('audit logger rejects an authenticated user from another tenant', function () {
    $tenantA = Tenant::factory()->create();
    $tenantB = Tenant::factory()->create();

    $this->actingAs(User::factory()->create(['tenant_id' => $tenantB->id]));

    expect(fn () => TenantContext::run($tenantA, fn () => app(AuditLogger::class)->log('record.changed')))
        ->toThrow(CrossTenantWriteException::class);

    $this->assertDatabaseCount('audit_logs', 0);
});

test('audit logger redacts sensitive property values at any depth', function () {
    $tenant = Tenant::factory()->create();

    $log = TenantContext::run($tenant, fn () => app(AuditLogger::class)->log('user.created', properties: [
        'email' => 'cashier@example.test',
        'Password' => 'secret-password',
        'input' => [
            'password_confirmation' => 'secret-password',
            'remember_token' => 'abc123',
        ],
    ]));

    expect($log->properties)->toBe([
        'email' => 'cashier@example.test',
        'Password' => AuditLogger::REDACTED,
        'input' => [
            'password_confirmation' => AuditLogger::REDACTED,
            'remember_token' => AuditLogger::REDACTED,
        ],
    ]);
});

test('audit logger records old and new values of the last save', function () {
    $tenant = Tenant::factory()->create();

    $log = TenantContext::run($tenant, function () {
        $patient = Patient::factory()->create(['phone' => '0700000000']);
        $patient->update(['phone' => '0711111111']);

        return app(AuditLogger::class)->logChanges('patient.updated', $patient, properties: ['reason' => 'Typo']);
    });

    expect($log?->properties)->toBe([
        'reason' => 'Typo',
        'old' => ['phone' => '0700000000'],
        'new' => ['phone' => '0711111111'],
    ]);
});

test('audit logger records old and new values with matching cast types', function () {
    $tenant = Tenant::factory()->create();

    $log = TenantContext::run($tenant, function () {
        $labTest = LabTest::factory()->create(['is_active' => true]);
        $labTest->update(['is_active' => false]);

        return app(AuditLogger::class)->logChanges('catalog.test.updated', $labTest);
    });

    expect($log?->properties)->toBe([
        'old' => ['is_active' => true],
        'new' => ['is_active' => false],
    ]);
});

test('audit logger redacts hidden attributes when recording changes', function () {
    $tenant = Tenant::factory()->create();
    $user = User::factory()->create(['tenant_id' => $tenant->id, 'name' => 'Old Name']);

    $user->update(['name' => 'New Name', 'password' => 'new-password']);

    $log = TenantContext::run($tenant, fn () => app(AuditLogger::class)->logChanges('user.updated', $user));

    expect($log?->properties)->toBe([
        'old' => ['name' => 'Old Name', 'password' => AuditLogger::REDACTED],
        'new' => ['name' => 'New Name', 'password' => AuditLogger::REDACTED],
    ]);
});

test('audit logger skips change entries when nothing audited changed', function () {
    $tenant = Tenant::factory()->create();

    $log = TenantContext::run($tenant, function () {
        $patient = Patient::factory()->create();
        $patient->touch();

        return app(AuditLogger::class)->logChanges('patient.updated', $patient);
    });

    expect($log)->toBeNull();
    $this->assertDatabaseCount('audit_logs', 0);
});

test('audit logs written by different tenants stay isolated', function () {
    $tenantA = Tenant::factory()->create();
    $tenantB = Tenant::factory()->create();
    $userA = User::factory()->create(['tenant_id' => $tenantA->id]);
    $userB = User::factory()->create(['tenant_id' => $tenantB->id]);

    $logA = TenantContext::run($tenantA, fn () => app(AuditLogger::class)->log(
        'record.a',
        description: 'Tenant A event.',
        actor: $userA,
        ip: '203.0.113.1',
    ));
    $logB = TenantContext::run($tenantB, fn () => app(AuditLogger::class)->log(
        'record.b',
        description: 'Tenant B event.',
        actor: $userB,
        ip: '203.0.113.2',
    ));

    expect($logA->tenant_id)->toBe($tenantA->id)
        ->and($logB->tenant_id)->toBe($tenantB->id);

    TenantContext::run($tenantA, function () use ($logA, $logB): void {
        expect(AuditLog::query()->pluck('id')->all())->toBe([$logA->id])
            ->and(AuditLog::query()->find($logB->id))->toBeNull();
    });

    TenantContext::run($tenantB, function () use ($logA, $logB): void {
        expect(AuditLog::query()->pluck('id')->all())->toBe([$logB->id])
            ->and(AuditLog::query()->find($logA->id))->toBeNull();
    });
});
