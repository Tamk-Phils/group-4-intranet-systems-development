<?php

namespace App\Http\Resources;

use App\Models\StoreItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin StoreItem
 */
class StoreItemResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'sku' => $this->sku,
            'name' => $this->name,
            'category' => $this->category,
            'description' => $this->description,
            'price_cents' => $this->price_cents,
            'formatted_price' => $this->formattedPrice(),
            'stock' => $this->stock,
            'is_active' => $this->is_active,
            'department' => $this->department?->only(['id', 'code', 'name']),
        ];
    }
}
