<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Payment\Enums\PaymentStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property int $id
 * @property int $order_id
 * @property string $gateway
 * @property string|null $gateway_transaction_id
 * @property float|string $amount
 * @property string $currency
 * @property PaymentStatus $status
 * @property array|null $gateway_response
 * @property string $idempotency_key
 * @property \Carbon\Carbon|null $paid_at
 * @property \Carbon\Carbon|null $created_at
 * @property \Carbon\Carbon|null $updated_at
 */
class PaymentResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'                     => $this->id,
            'order_id'               => $this->order_id,
            'gateway'                => $this->gateway,
            'gateway_transaction_id' => $this->gateway_transaction_id,
            'amount'                 => (float) $this->amount,
            'currency'               => $this->currency,
            'status'                 => $this->status->label(), // Human-readable string e.g. 'completed'
            'gateway_response'       => $this->gateway_response,
            'idempotency_key'        => $this->idempotency_key,
            'paid_at'                => $this->paid_at?->toIso8601String(),
            'created_at'             => $this->created_at?->toIso8601String(),
            'updated_at'             => $this->updated_at?->toIso8601String(),
        ];
    }
}
