<?php

namespace App\Modules\Sms\Exceptions;

use DomainException;

/** Wallet-এ যথেষ্ট SMS credit না থাকলে queue হবে না (ERD 103)। */
class InsufficientSmsBalanceException extends DomainException
{
    public function __construct(public readonly int $needed, public readonly int $available)
    {
        parent::__construct("SMS wallet-এ balance যথেষ্ট নয়: দরকার {$needed} credit, আছে {$available} credit। আগে balance যোগ করুন।");
    }
}
