<?php

namespace App\Payments;

enum PaymentStatus
{
    case Paid;
    /** Not finished yet: the customer is still at the bank, or it is being processed. */
    case Pending;
    /** Failed, cancelled or expired: the order can be cancelled. */
    case Failed;
}
