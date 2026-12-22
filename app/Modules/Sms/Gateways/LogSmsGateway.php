<?php

namespace App\Modules\Sms\Gateways;

use App\Modules\Sms\Contracts\SmsGatewayInterface;
use App\Modules\Sms\Contracts\SmsSendResult;
use App\Modules\Sms\Models\SmsMessage;
use Illuminate\Support\Facades\Log;

/**
 * Gateway ছাড়া queue/log mode (default): আসল SMS পাঠায় না, শুধু log করে।
 * Message 'queued' অবস্থাতেই থাকে — পরে আসল gateway চালু হলে একই
 * queue থেকে পাঠানো যাবে। কোনো খরচ নেই।
 */
class LogSmsGateway implements SmsGatewayInterface
{
    public function providerKey(): string
    {
        return 'log';
    }

    public function send(SmsMessage $message): SmsSendResult
    {
        Log::info('[SMS log mode] Real SMS not sent, message is queued', [
            'sms_message_id' => $message->id,
            'institute_id' => $message->institute_id,
            'phone' => $message->recipient_phone,
            'trigger' => $message->trigger_type?->value,
            'body' => $message->message_body,
        ]);

        return SmsSendResult::loggedOnly();
    }
}
