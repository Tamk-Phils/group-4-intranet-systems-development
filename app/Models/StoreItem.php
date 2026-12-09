<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StoreItem extends Model
{
    use HasFactory;

    public const CATEGORIES = [
        'Hardware',
        'Apparel',
        'Stationery',
        'Software',
        'Accessories',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'sku',
        'name',
        'category',
        'description',
        'price_cents',
        'stock',
        'is_active',
        'department_id',
        'created_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price_cents' => 'integer',
            'stock' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(StoreOrderItem::class);
    }

    /**
     * Scope to active catalog products.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Compute the exact server-side line total in cents for a given quantity.
     */
    public function calculateLineTotalCents(int $quantity): int
    {
        $safeQuantity = max(0, $quantity);

        return $this->price_cents * $safeQuantity;
    }

    /**
     * Format price cents into a human-readable currency string.
     */
    public function formattedPrice(): string
    {
        return '$'.number_format($this->price_cents / 100, 2);
    }
}
