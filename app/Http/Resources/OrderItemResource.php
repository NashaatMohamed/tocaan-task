<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property int $id
 * @property string $product_name
 * @property int $quantity
 * @property float|string $unit_price
 * @property float|string $subtotal
 */
class OrderItemResource extends JsonResource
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
            'product_name' => $this->product_name,
            'quantity'     => $this->quantity,
            'unit_price'   => (float) $this->unit_price,
            'subtotal'     => (float) $this->subtotal,
        ];
    }
}
