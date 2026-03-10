<?php

namespace App\Services\Sms;

use App\Contracts\SmsProviderInterface;
use App\Exceptions\UnsupportedSmsProviderException;

class SmsProviderFactory
{
    public function make(string $provider): SmsProviderInterface
    {
        /** @var array<string, class-string> $providers */
        $providers = config('sms.providers', []);

        if (! isset($providers[$provider])) {
            throw new UnsupportedSmsProviderException("Unsupported SMS provider [{$provider}].");
        }

        $instance = app($providers[$provider]);

        if (! $instance instanceof SmsProviderInterface) {
            throw new UnsupportedSmsProviderException(
                "Configured provider [{$provider}] does not implement SmsProviderInterface."
            );
        }

        return $instance;
    }
}
