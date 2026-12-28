<?php

namespace App\Support\Orders;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Support\Billing\Money;

class OrderHistoryPayload
{
    /**
     * The order as the patient profile history table receives it.
     *
     * @return array{
     *     id: int,
     *     order_number: string,
     *     created_at: string|null,
     *     status: string,
     *     status_label: string,
     *     total_minor: int|null,
     *     total_formatted: string|null,
     *     balance_minor: int|null,
     *     balance_formatted: string|null,
     *     report_url: string|null,
     * }
     */
    public static function from(Order $order, bool $canViewReport): array
    {
        $invoice = $order->invoice;

        return [
            'id' => $order->id,
            'order_number' => $order->order_number,
            'created_at' => $order->created_at?->toIso8601String(),
            'status' => $order->status->value,
            'status_label' => $order->status->label(),
            'total_minor' => $invoice?->total_minor,
            'total_formatted' => $invoice === null ? null : Money::format($invoice->total_minor),
            'balance_minor' => $invoice?->balance_minor,
            'balance_formatted' => $invoice === null ? null : Money::format($invoice->balance_minor),
            'report_url' => $canViewReport && $order->status === OrderStatus::Completed
                ? route('orders.report', ['order' => $order], false)
                : null,
        ];
    }
}
