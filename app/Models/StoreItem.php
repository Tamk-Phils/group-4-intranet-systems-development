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
     * Format the unit price in FCFA.
     */
    public function formattedPrice(): string
    {
        return number_format($this->price_cents, 0).' FCFA';
    }

    protected static function booted(): void
    {
        static::creating(function (StoreItem $item): void {
            if (blank($item->sku)) {
                $item->sku = static::generateSku($item->category);
            }
        });
    }

    public static function generateSku(?string $category): string
    {
        $prefixes = [
            'Hardware' => 'HW',
            'Apparel' => 'APP',
            'Stationery' => 'STN',
            'Software' => 'SW',
            'Accessories' => 'ACC',
        ];

        $categoryPrefix = $prefixes[$category] ?? 'GEN';
        $skuPrefix = 'TB-'.$categoryPrefix.'-';

        $usedNumbers = static::query()
            ->where('sku', 'like', $skuPrefix.'%')
            ->pluck('sku')
            ->map(function (string $sku) use ($skuPrefix): ?int {
                $suffix = substr($sku, strlen($skuPrefix));

                return ctype_digit($suffix) ? (int) $suffix : null;
            })
            ->filter()
            ->all();

        $nextNumber = $usedNumbers === [] ? 101 : max($usedNumbers) + 1;

        do {
            $sku = $skuPrefix.str_pad((string) $nextNumber++, 3, '0', STR_PAD_LEFT);
        } while (static::query()->where('sku', $sku)->exists());

        return $sku;
    }
}
