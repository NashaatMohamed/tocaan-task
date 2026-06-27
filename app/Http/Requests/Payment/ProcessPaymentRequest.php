<?php

declare(strict_types=1);

namespace App\Http\Requests\Payment;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProcessPaymentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true; // Auth handled via auth:api middleware and Controller Gate checks
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'gateway'         => ['required', 'string', Rule::in(config('payment.enabled', []))],
            'amount'          => ['required', 'numeric', 'gt:0'],
            'currency'        => ['required', 'string', 'size:3'],
            'idempotency_key' => ['required', 'string', 'max:255'],
            'gateway_payload' => ['nullable', 'array'],
        ];
    }
}
