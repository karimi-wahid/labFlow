<?php

use App\Enums\AbnormalFlag;
use App\Enums\InvoiceStatus;
use App\Enums\OrderItemStatus;
use App\Enums\OrderStatus;
use App\Enums\SampleStatus;
use App\Enums\TenantStatus;
use App\Enums\UserRole;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Result;
use App\Models\Sample;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Database\Seeders\DemoSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Run the demo seeder as if the application were in the local environment and return its console output.
 */
function seedDemoInLocalEnvironment(): string
{
    $originalEnvironment = app()['env'];
    app()['env'] = 'local';

    try {
        Artisan::call('db:seed', ['--class' => DemoSeeder::class]);

        return Artisan::output();
    } finally {
        app()['env'] = $originalEnvironment;
    }
}

test('demo seeder does nothing outside the local environment', function () {
    $this->seed(DemoSeeder::class);

    expect(Plan::query()->count())->toBe(0)
        ->and(Tenant::query()->count())->toBe(0)
        ->and(User::query()->count())->toBe(0)
        ->and(DB::table('patients')->count())->toBe(0)
        ->and(DB::table('orders')->count())->toBe(0)
        ->and(DB::table('order_items')->count())->toBe(0)
        ->and(DB::table('samples')->count())->toBe(0)
        ->and(DB::table('results')->count())->toBe(0)
        ->and(DB::table('invoices')->count())->toBe(0)
        ->and(DB::table('payments')->count())->toBe(0);
});

test('demo seeder creates four demo laboratories with a user for every plan role', function () {
    seedDemoInLocalEnvironment();

    $expectedTenants = [
        'demo-solo' => [
            'plan' => 'solo',
            'users' => [
                ['role' => UserRole::Owner, 'email' => 'owner@demo-solo.test', 'is_owner' => true],
            ],
        ],
        'demo-basic' => [
            'plan' => 'basic',
            'users' => [
                ['role' => UserRole::Doctor, 'email' => 'doctor@demo-basic.test', 'is_owner' => true],
                ['role' => UserRole::LabTechnician, 'email' => 'technician@demo-basic.test', 'is_owner' => false],
            ],
        ],
        'demo-standard' => [
            'plan' => 'standard',
            'users' => [
                ['role' => UserRole::Doctor, 'email' => 'doctor@demo-standard.test', 'is_owner' => true],
                ['role' => UserRole::Receptionist, 'email' => 'receptionist@demo-standard.test', 'is_owner' => false],
                ['role' => UserRole::LabTechnician, 'email' => 'technician@demo-standard.test', 'is_owner' => false],
            ],
        ],
        'demo-professional' => [
            'plan' => 'professional',
            'users' => [
                ['role' => UserRole::Doctor, 'email' => 'doctor@demo-professional.test', 'is_owner' => true],
                ['role' => UserRole::Receptionist, 'email' => 'receptionist@demo-professional.test', 'is_owner' => false],
                ['role' => UserRole::LabTechnician, 'email' => 'technician@demo-professional.test', 'is_owner' => false],
                ['role' => UserRole::Manager, 'email' => 'manager@demo-professional.test', 'is_owner' => false],
            ],
        ],
    ];

    $tenants = Tenant::query()->with('plan')->get()->keyBy('slug');

    expect($tenants->keys()->sort()->values()->all())
        ->toBe(collect(array_keys($expectedTenants))->sort()->values()->all());

    foreach ($expectedTenants as $slug => $expected) {
        $tenant = $tenants[$slug];

        expect($tenant->plan->slug)->toBe($expected['plan'])
            ->and($tenant->status)->toBe(TenantStatus::Active);

        $users = User::query()->where('tenant_id', $tenant->id)->orderBy('id')->get();

        expect($users)->toHaveCount(count($expected['users']));

        foreach ($expected['users'] as $index => $expectedUser) {
            $user = $users[$index];

            expect($user->role)->toBe($expectedUser['role'])
                ->and($user->email)->toBe($expectedUser['email'])
                ->and((bool) $user->is_owner)->toBe($expectedUser['is_owner'])
                ->and((bool) $user->is_active)->toBeTrue()
                ->and($user->email_verified_at)->not->toBeNull()
                ->and(Hash::check(DemoSeeder::PASSWORD, $user->password))->toBeTrue();
        }
    }
});

test('demo seeder creates patients and orders in pending, in progress, awaiting review and completed states', function () {
    seedDemoInLocalEnvironment();

    foreach (Tenant::query()->orderBy('id')->get() as $tenant) {
        TenantContext::run($tenant, function (): void {
            expect(Patient::query()->count())->toBe(2)
                ->and(Order::query()->count())->toBe(4);

            $orders = Order::query()
                ->with(['items.results', 'items.sample', 'samples'])
                ->get();

            $pending = $orders->filter(fn (Order $order): bool => $order->status === OrderStatus::Pending);
            $inProgress = $orders->filter(fn (Order $order): bool => $order->status === OrderStatus::InProgress);
            $completed = $orders->filter(fn (Order $order): bool => $order->status === OrderStatus::Completed);

            expect($pending)->toHaveCount(1)
                ->and($inProgress)->toHaveCount(2)
                ->and($completed)->toHaveCount(1);

            $pendingOrder = $pending->first();

            expect($pendingOrder->items)->not->toBeEmpty()
                ->and($pendingOrder->items->every(fn (OrderItem $item): bool => $item->status === OrderItemStatus::Pending))->toBeTrue()
                ->and($pendingOrder->items->sum(fn (OrderItem $item): int => $item->results->count()))->toBe(0)
                ->and($pendingOrder->samples)->not->toBeEmpty()
                ->and($pendingOrder->samples->every(fn (Sample $sample): bool => $sample->status === SampleStatus::Pending))->toBeTrue();

            $processingOrder = $inProgress->first(
                fn (Order $order): bool => $order->items->every(fn (OrderItem $item): bool => $item->status === OrderItemStatus::Processing),
            );
            $awaitingReviewOrder = $inProgress->first(
                fn (Order $order): bool => $order->items->every(fn (OrderItem $item): bool => $item->status === OrderItemStatus::ResultEntered),
            );

            expect($processingOrder)->not->toBeNull()
                ->and($awaitingReviewOrder)->not->toBeNull()
                ->and($processingOrder->items->sum(fn (OrderItem $item): int => $item->results->count()))->toBe(0)
                ->and($awaitingReviewOrder->items->every(fn (OrderItem $item): bool => $item->results->isNotEmpty()))->toBeTrue()
                ->and($processingOrder->samples->every(fn (Sample $sample): bool => $sample->status === SampleStatus::Received))->toBeTrue()
                ->and($awaitingReviewOrder->samples->every(fn (Sample $sample): bool => $sample->status === SampleStatus::Received))->toBeTrue();

            $completedOrder = $completed->first();

            expect($completedOrder->completed_at)->not->toBeNull()
                ->and($completedOrder->items->every(fn (OrderItem $item): bool => $item->status === OrderItemStatus::Approved))->toBeTrue()
                ->and($completedOrder->items->every(fn (OrderItem $item): bool => $item->results->isNotEmpty()))->toBeTrue()
                ->and($completedOrder->items->every(fn (OrderItem $item): bool => $item->reviewed_at !== null && $item->reviewed_by !== null))->toBeTrue()
                ->and($completedOrder->samples->every(fn (Sample $sample): bool => $sample->status === SampleStatus::Completed))->toBeTrue();

            foreach ($orders as $order) {
                foreach ($order->items as $item) {
                    expect($item->sample_id)->not->toBeNull()
                        ->and($item->sample)->not->toBeNull()
                        ->and($item->test_code)->not->toBeEmpty();

                    foreach ($item->results as $result) {
                        expect($result->value)->not->toBeNull()
                            ->and($result->abnormal_flag)->not->toBeNull();
                    }
                }
            }
        });
    }
});

test('demo seeder reconciles invoices and payments for every order', function () {
    seedDemoInLocalEnvironment();

    foreach (Tenant::query()->orderBy('id')->get() as $tenant) {
        TenantContext::run($tenant, function (): void {
            $orders = Order::query()->with(['items', 'invoice.payments'])->get();

            expect($orders)->toHaveCount(4);

            foreach ($orders as $order) {
                $invoice = $order->invoice;

                expect($invoice)->not->toBeNull();

                $subtotal = $order->items->sum('price_minor');
                $paid = $invoice->payments->sum('amount_minor');

                expect($invoice->subtotal_minor)->toBe($subtotal)
                    ->and($invoice->total_minor)->toBe($subtotal)
                    ->and($invoice->discount_minor)->toBe(0)
                    ->and($invoice->paid_minor)->toBe($paid)
                    ->and($invoice->balance_minor)->toBe($invoice->total_minor - $paid)
                    ->and($invoice->payments->sum('amount_minor'))->toBe($invoice->paid_minor)
                    ->and($invoice->payments->every(fn (Payment $payment): bool => $payment->invoice_id === $invoice->id))->toBeTrue();

                if ($order->status === OrderStatus::Pending) {
                    expect($invoice->status)->toBe(InvoiceStatus::Unpaid)
                        ->and($invoice->paid_minor)->toBe(0)
                        ->and($invoice->payments)->toHaveCount(0);
                } elseif ($order->items->every(fn (OrderItem $item): bool => $item->status === OrderItemStatus::Processing)) {
                    expect($invoice->status)->toBe(InvoiceStatus::Partial)
                        ->and($invoice->paid_minor)->toBeGreaterThan(0)
                        ->and($invoice->paid_minor)->toBeLessThan($invoice->total_minor)
                        ->and($invoice->payments)->toHaveCount(1);
                } else {
                    expect($invoice->status)->toBe(InvoiceStatus::Paid)
                        ->and($invoice->paid_minor)->toBe($invoice->total_minor)
                        ->and($invoice->balance_minor)->toBe(0)
                        ->and($invoice->payments)->toHaveCount(1);
                }
            }

            expect(Invoice::query()->get()->countBy(fn (Invoice $invoice): string => $invoice->status->value)->sortKeys()->all())
                ->toBe([
                    'paid' => 2,
                    'partial' => 1,
                    'unpaid' => 1,
                ]);
        });
    }
});

test('demo seeder prints demo credentials and can run again without duplicating data', function () {
    $output = seedDemoInLocalEnvironment();

    $emails = [
        'owner@demo-solo.test',
        'doctor@demo-basic.test',
        'technician@demo-basic.test',
        'doctor@demo-standard.test',
        'receptionist@demo-standard.test',
        'technician@demo-standard.test',
        'doctor@demo-professional.test',
        'receptionist@demo-professional.test',
        'technician@demo-professional.test',
        'manager@demo-professional.test',
    ];

    expect($output)->toContain('Local demo accounts are ready')
        ->and($output)->toContain(DemoSeeder::PASSWORD);

    foreach ($emails as $email) {
        expect($output)->toContain($email);
    }

    $tables = [
        'tenants',
        'users',
        'patients',
        'orders',
        'order_items',
        'samples',
        'results',
        'invoices',
        'payments',
        'test_categories',
        'lab_tests',
    ];

    $counts = collect($tables)
        ->mapWithKeys(fn (string $table): array => [$table => DB::table($table)->count()])
        ->all();

    expect($counts['tenants'])->toBe(4)
        ->and($counts['users'])->toBe(10)
        ->and($counts['patients'])->toBe(8)
        ->and($counts['orders'])->toBe(16)
        ->and($counts['invoices'])->toBe(16)
        ->and($counts['test_categories'])->toBe(28)
        ->and($counts['lab_tests'])->toBe(76);

    $secondOutput = seedDemoInLocalEnvironment();

    expect(collect($tables)
        ->mapWithKeys(fn (string $table): array => [$table => DB::table($table)->count()])
        ->all())->toBe($counts)
        ->and($secondOutput)->toContain('owner@demo-solo.test')
        ->and(Plan::query()->count())->toBe(4);
});

test('demo orders follow a timeline spread over the past week', function () {
    seedDemoInLocalEnvironment();

    foreach (Tenant::query()->orderBy('id')->get() as $tenant) {
        TenantContext::run($tenant, function (): void {
            $orders = Order::query()->with(['items', 'samples', 'invoice.payments'])->get();

            expect($orders->map(fn (Order $order): string => $order->created_at->toDateString())->unique())->toHaveCount(4);

            foreach ($orders as $order) {
                expect($order->created_at->lessThanOrEqualTo(now()))->toBeTrue();

                foreach ($order->invoice->payments as $payment) {
                    expect($payment->created_at->greaterThan($order->created_at))->toBeTrue()
                        ->and($payment->paid_at->toDateString())->toBe($payment->created_at->toDateString());
                }

                foreach ($order->samples->whereNotNull('collected_at') as $sample) {
                    expect($sample->collected_at->greaterThan($order->created_at))->toBeTrue()
                        ->and($sample->received_at->greaterThan($sample->collected_at))->toBeTrue();
                }

                foreach ($order->items->whereNotNull('result_entered_at') as $item) {
                    expect($item->result_entered_at->greaterThan($order->samples->max('received_at')))->toBeTrue();

                    if ($item->reviewed_at !== null) {
                        expect($item->reviewed_at->greaterThan($item->result_entered_at))->toBeTrue();
                    }
                }

                if ($order->completed_at !== null) {
                    expect($order->completed_at->greaterThanOrEqualTo($order->items->max('reviewed_at')))->toBeTrue();
                }
            }
        });
    }
});

test('demo results use the patient reference range and flag one elevated value for review', function () {
    seedDemoInLocalEnvironment();

    $tenant = Tenant::query()->where('slug', 'demo-standard')->sole();

    TenantContext::run($tenant, function (): void {
        $results = Result::query()
            ->with(['labTestComponent', 'orderItem'])
            ->get()
            ->keyBy(fn (Result $result): string => $result->orderItem->test_code.':'.$result->labTestComponent->name);

        $hemoglobin = $results['CBC:Hemoglobin'];
        $hematocrit = $results['CBC:Hematocrit'];

        expect($hemoglobin->orderItem->status)->toBe(OrderItemStatus::ResultEntered)
            ->and($hemoglobin->abnormal_flag)->toBe(AbnormalFlag::High)
            ->and((float) $hemoglobin->value)->toBeGreaterThan(15.5)
            ->and($hematocrit->value)->toBe('41')
            ->and($hematocrit->abnormal_flag)->toBe(AbnormalFlag::Normal)
            ->and($results->filter(fn (Result $result): bool => $result->abnormal_flag !== AbnormalFlag::Normal))->toHaveCount(1);
    });
});

test('demo credentials mark laboratory owners', function () {
    $output = seedDemoInLocalEnvironment();

    expect($output)->toContain('Doctor (owner)')
        ->and($output)->toContain('Laboratory Owner')
        ->and($output)->not->toContain('Laboratory Owner (owner)')
        ->and($output)->not->toContain('Lab Technician (owner)');
});
