<?php

namespace App\Payments;

use App\Models\Order;

/**
 * What the shop needs from a payment provider. Mollie implements it; tests use a fake.
 * Same idea as a small interface in Go: the checkout depends on this, not on Mollie.
 */
interface PaymentGateway
{
    /** Starts a payment, stores its id on the order and returns the URL to send the customer to. */
    public function startPayment(Order $order): string;

    public function status(string $paymentId): PaymentStatus;
}
