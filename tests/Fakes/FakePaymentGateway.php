<?php

namespace Tests\Fakes;

use App\Models\Order;
use App\Payments\PaymentGateway;
use App\Payments\PaymentStatus;

/** Stands in for Mollie in tests: no network, and the test decides the outcome. */
class FakePaymentGateway implements PaymentGateway
{
    public PaymentStatus $nextStatus = PaymentStatus::Pending;

    public function startPayment(Order $order): string
    {
        $order->update(['payment_id' => 'tr_fake_'.$order->id]);

        return 'https://mollie.test/checkout/'.$order->id;
    }

    public function status(string $paymentId): PaymentStatus
    {
        return $this->nextStatus;
    }
}
