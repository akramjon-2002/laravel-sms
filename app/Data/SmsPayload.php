<?php

namespace App\Data;

readonly class SmsPayload
{
    public function __construct(
        public int $projectId,
        public string $phone,
        public string $message,
    ) {}
}
