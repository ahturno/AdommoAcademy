<?php

namespace App\Modules\Sms\Contracts;

use App\Modules\Sms\Models\SmsMessage;

/**
 * SMS provider adapter-এর চুক্তি (ERD D16: gateway-agnostic)।
 * এখন LogSmsGateway (queue/log mode); পরে BulkSMSBD জাতীয় provider
 * এই interface implement করে বসবে, মূল code বদলাবে না।
 */
interface SmsGatewayInterface
{
    public function providerKey(): string;

    public function send(SmsMessage $message): SmsSendResult;
}
