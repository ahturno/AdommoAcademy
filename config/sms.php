<?php

return [

    /*
    |--------------------------------------------------------------------------
    | SMS gateway driver
    |--------------------------------------------------------------------------
    | 'log' (default): gateway ছাড়া queue/log mode — SMS sms_messages-এ
    | queued থাকে, আসল SMS যায় না, টাকা খরচ হয় না। পরে provider কেনা হলে
    | SMS_DRIVER=bulksmsbd + API key বসালেই queue worker পাঠাবে।
    | Paid gateway চালু করা মালিকের অনুমতি ছাড়া নয়।
    */

    'driver' => env('SMS_DRIVER', 'log'),

    'bulksmsbd' => [
        'api_key' => env('BULKSMSBD_API_KEY'),
        'sender_id' => env('BULKSMSBD_SENDER_ID'),
        'base_url' => env('BULKSMSBD_BASE_URL', 'https://bulksmsbd.net/api'),
    ],

];
