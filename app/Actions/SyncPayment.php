<?php

namespace App\Actions;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Payments\PaymentGateway;
use App\Payments\PaymentStatus;

/**
 * Asks the payment provider how an online order stands and updates it.
 * Called by the webhook and when the customer comes back, so it must be safe to run twice.
 */
class SyncPayment
{
    public function handle(Order $order): Order
    {
        if ($order->status !== OrderStatus::AwaitingPayment || ! $order->payment_id) {
            return $order;
        }

        // Asked for here, not in the constructor: a reservation must show without a Mollie key.
        match (app(PaymentGateway::class)->status($order->payment_id)) {

            PaymentStatus::Paid => $order->update(['status' => OrderStatus::Paid]),
            PaymentStatus::Failed => $order->cancel(),
            PaymentStatus::Pending => null,
        };

        return $order;
    }
}
