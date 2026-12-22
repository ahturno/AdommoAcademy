<?php

namespace App\Modules\Sms\Contracts;

/** Gateway দিয়ে পাঠানোর ফলাফল। */
final readonly class SmsSendResult
{
    public function __construct(
        public bool $success,
        public string $providerKey,
        public ?string $providerMessageId = null,
        public ?string $failureReason = null,
        /** log mode: আসল SMS যায়নি, message queued-ই থাকবে */
        public bool $queuedOnly = false,
    ) {}

    public static function sent(string $providerKey, ?string $providerMessageId = null): self
    {
        return new self(true, $providerKey, $providerMessageId);
    }

    public static function failed(string $providerKey, string $reason): self
    {
        return new self(false, $providerKey, failureReason: $reason);
    }

    public static function loggedOnly(): self
    {
        return new self(true, 'log', queuedOnly: true);
    }
}
