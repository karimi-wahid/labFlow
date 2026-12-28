<?php

namespace App\Http\Controllers\Orders;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class OrderReportController extends Controller
{
    /**
     * Placeholder for the approved report preview (LMS-038).
     *
     * Only completed orders have a report, so other orders return 404.
     */
    public function show(Order $order): Response
    {
        Gate::authorize('viewReport', $order);

        abort_unless($order->status === OrderStatus::Completed, 404);

        return Inertia::render('placeholder', [
            'title' => 'Lab report',
            'description' => "The report for order {$order->order_number} is coming in a later release.",
            'patient_age' => $order->patientAgeLabel(),
        ]);
    }
}
