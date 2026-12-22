<?php

namespace App\Modules\Sms\Gateways;

use App\Modules\Sms\Contracts\SmsGatewayInterface;
use App\Modules\Sms\Contracts\SmsSendResult;
use App\Modules\Sms\Models\SmsMessage;
use DomainException;

/**
 * BulkSMSBD adapter-এর জায়গা তৈরি — এখনো চালু নয়।
 *
 * চালু করতে লাগবে (মালিকের অনুমতি + paid account):
 *  1. .env-এ SMS_DRIVER=bulksmsbd, BULKSMSBD_API_KEY, BULKSMSBD_SENDER_ID
 *  2. send()-এ provider API call (POST {base_url}/smsapi, api_key,
 *     senderid, number, message) + response থেকে provider_message_id
 * ততদিন send() ডাকলে স্পষ্ট error আসবে — ভুল করে আসল SMS/খরচ হবে না।
 */
class BulkSmsBdGateway implements SmsGatewayInterface
{
    public function providerKey(): string
    {
        return 'bulksmsbd';
    }

    public function send(SmsMessage $message): SmsSendResult
    {
        if (empty(config('sms.bulksmsbd.api_key')) || empty(config('sms.bulksmsbd.sender_id'))) {
            throw new DomainException('BulkSMSBD gateway is not configured (no API key / sender ID). SMS will stay in queue/log mode.');
        }

        throw new DomainException('BulkSMSBD gateway is not enabled yet — API integration requires the owner\'s permission.');
    }
}
