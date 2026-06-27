<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Order\Enums\OrderStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property int $id
 * @property OrderStatus $status
 * @property string $currency
 * @property float|string $total_amount
 * @property string|null $notes
 * @property \Carbon\Carbon|null $created_at
 * @property \Carbon\Carbon|null $updated_at
 */
class OrderResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'           => $this->id,
            'status'       => $this->status->label(), // Human-readable string e.g. 'pending'
            'currency'     => $this->currency,
            'total_amount' => (float) $this->total_amount,
            'notes'        => $this->notes,
            'created_at'   => $this->created_at?->toIso8601String(),
            'updated_at'   => $this->updated_at?->toIso8601String(),
            'items'        => OrderItemResource::collection($this->whenLoaded('items')),
        ];
    }
}
