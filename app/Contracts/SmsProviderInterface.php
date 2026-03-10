<?php

namespace App\Contracts;

use App\Data\SmsPayload;
use App\Data\SmsSendResult;

interface SmsProviderInterface
{
    public function send(SmsPayload $payload): SmsSendResult;
}
