<?php

use App\Enums\InvoiceStatus;
use App\Enums\OrderItemStatus;
use App\Enums\OrderStatus;
use App\Enums\SampleStatus;
use App\Models\AuditLog;
use App\Models\Concerns\BelongsToTenant;
use App\Models\Invoice;
use App\Models\LabTest;
use App\Models\LabTestComponent;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\ReferenceRange;
use App\Models\Result;
use App\Models\Sample;
use App\Models\Tenant;
use App\Models\TestCategory;
use App\Support\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Model;

dataset('model factories', [
    'plan' => [Plan::class],
    'tenant' => [Tenant::class],
    'patient' => [Patient::class],
    'category' => [TestCategory::class],
    'test' => [LabTest::class],
    'test component' => [LabTestComponent::class],
    'reference range' => [ReferenceRange::class],
    'order' => [Order::class],
    'order item' => [OrderItem::class],
    'sample' => [Sample::class],
    'result' => [Result::class],
    'invoice' => [Invoice::class],
    'payment' => [Payment::class],
    'audit log' => [AuditLog::class],
]);

test('each model factory creates a valid record', function (string $modelClass) {
    if (in_array(BelongsToTenant::class, class_uses_recursive($modelClass), true)) {
        $tenant = Tenant::factory()->create();
        $model = TenantContext::run($tenant, fn (): Model => $modelClass::factory()->create());

        expect($model->getAttribute('tenant_id'))->toBe($tenant->id)
            ->and(TenantContext::run($tenant, fn (): ?Model => $modelClass::query()->find($model->getKey())))->not->toBeNull();
    } else {
        $model = $modelClass::factory()->create();

        expect($modelClass::query()->find($model->getKey()))->not->toBeNull();
    }

    expect($model)->toBeInstanceOf($modelClass)
        ->and($model->exists)->toBeTrue();
})->with('model factories');

test('invoice payment states keep payments and totals in agreement', function (string $state, InvoiceStatus $status) {
    $tenant = Tenant::factory()->create();

    TenantContext::run($tenant, function () use ($state, $status): void {
        $invoice = Invoice::factory()->{$state}()->create()->load('payments');

        expect($invoice->status)->toBe($status)
            ->and($invoice->paid_minor)->toBeGreaterThan(0)
            ->and($invoice->payments->sum('amount_minor'))->toBe($invoice->paid_minor)
            ->and($invoice->balance_minor)->toBe($invoice->total_minor - $invoice->paid_minor);
    });
})->with([
    'partial' => ['partial', InvoiceStatus::Partial],
    'paid' => ['paid', InvoiceStatus::Paid],
]);

test('workflow states set their status and timestamps in order', function () {
    $tenant = Tenant::factory()->create();

    TenantContext::run($tenant, function (): void {
        $order = Order::factory()->completed()->create();
        $item = OrderItem::factory()->approved()->create();
        $sample = Sample::factory()->received()->create();

        expect(Order::factory()->inProgress()->create()->status)->toBe(OrderStatus::InProgress)
            ->and($order->status)->toBe(OrderStatus::Completed)
            ->and($order->completed_at)->not->toBeNull()
            ->and(OrderItem::factory()->resultEntered()->create()->status)->toBe(OrderItemStatus::ResultEntered)
            ->and($item->status)->toBe(OrderItemStatus::Approved)
            ->and($item->reviewed_at->greaterThan($item->result_entered_at))->toBeTrue()
            ->and(Sample::factory()->collected()->create()->status)->toBe(SampleStatus::Collected)
            ->and($sample->status)->toBe(SampleStatus::Received)
            ->and($sample->received_at->greaterThan($sample->collected_at))->toBeTrue();
    });
});
