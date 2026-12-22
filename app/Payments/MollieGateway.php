<?php

namespace App\Payments;

use App\Models\Order;
use Mollie\Api\MollieApiClient;

class MollieGateway implements PaymentGateway
{
    public function __construct(private MollieApiClient $mollie) {}

    public function startPayment(Order $order): string
    {
        $payment = $this->mollie->payments->create(array_filter([
            'amount' => [
                'currency' => 'EUR',
                'value' => number_format($order->total_cents / 100, 2, '.', ''),
            ],
            'description' => "Bestelling {$order->reference}",
            'redirectUrl' => route('orders.show', $order),
            // Mollie can't reach localhost, so locally the order page checks the status instead.
            'webhookUrl' => app()->isLocal() ? null : route('webhooks.mollie'),
            'metadata' => ['order' => $order->reference],
        ]));

        $order->update(['payment_id' => $payment->id]);

        return $payment->getCheckoutUrl();
    }

    public function status(string $paymentId): PaymentStatus
    {
        $payment = $this->mollie->payments->get($paymentId);

        return match (true) {
            $payment->isPaid() => PaymentStatus::Paid,
            $payment->isFailed(), $payment->isCanceled(), $payment->isExpired() => PaymentStatus::Failed,
            default => PaymentStatus::Pending,
        };
    }
}
