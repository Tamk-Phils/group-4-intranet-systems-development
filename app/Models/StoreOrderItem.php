<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StoreOrderItem extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'store_order_id',
        'store_item_id',
        'item_sku',
        'item_name',
        'unit_price_cents',
        'quantity',
        'line_total_cents',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'unit_price_cents' => 'integer',
            'quantity' => 'integer',
            'line_total_cents' => 'integer',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(StoreOrder::class, 'store_order_id');
    }

    public function storeItem(): BelongsTo
    {
        return $this->belongsTo(StoreItem::class, 'store_item_id');
    }
}
