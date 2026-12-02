<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Dto\Payment\StripeWebhookDto;
use Illuminate\Foundation\Http\FormRequest;

final class StripeWebhookRequest extends FormRequest
{
    public function rules(): array
    {
        return [];
    }

    public function toDto(): StripeWebhookDto
    {
        return new StripeWebhookDto($this->getContent(), (string) $this->header('Stripe-Signature'));
    }
}
