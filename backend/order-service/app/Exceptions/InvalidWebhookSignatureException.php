<?php

declare(strict_types=1);

namespace App\Exceptions;

final class InvalidWebhookSignatureException extends BadRequestException
{
    public function __construct()
    {
        parent::__construct('Invalid webhook signature.');
    }
}
