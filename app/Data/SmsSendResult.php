<?php

namespace App\Data;

class SmsSendResult
{
    /**
     * @param  array<string, mixed>|null  $response
     */
    public function __construct(
        public bool $success,
        public string $status,
        public ?string $providerMessageId = null,
        public ?array $response = null,
        public ?string $error = null,
    ) {}

    /**
     * @param  array<string, mixed>  $response
     */
    public static function success(
        string $status,
        ?string $providerMessageId = null,
        array $response = []
    ): self {
        return new self(
            success: true,
            status: $status,
            providerMessageId: $providerMessageId,
            response: $response,
        );
    }

    /**
     * @param  array<string, mixed>  $response
     */
    public static function failure(
        string $error,
        string $status = 'failed',
        array $response = []
    ): self {
        return new self(
            success: false,
            status: $status,
            response: $response,
            error: $error,
        );
    }
}
