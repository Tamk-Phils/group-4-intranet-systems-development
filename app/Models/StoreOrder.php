<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StoreOrder extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_FULFILLED = 'fulfilled';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_APPROVED,
        self::STATUS_FULFILLED,
        self::STATUS_CANCELLED,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'order_number',
        'user_id',
        'department_id',
        'status',
        'subtotal_cents',
        'service_fee_cents',
        'total_cents',
        'cost_center',
        'delivery_location',
        'notes',
        'reviewed_by',
        'reviewed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'subtotal_cents' => 'integer',
            'service_fee_cents' => 'integer',
            'total_cents' => 'integer',
            'reviewed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(StoreOrderItem::class);
    }

    /**
     * Restrict visible store orders according to RBAC role hierarchy.
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $query;
        }

        if ($user->isDepartmentHead()) {
            $deptIds = $user->managedDepartmentIds();

            return $query->where(function (Builder $q) use ($user, $deptIds): void {
                $q->where('user_id', $user->id)
                    ->orWhereIn('department_id', $deptIds);
            });
        }

        return $query->where('user_id', $user->id);
    }

    /**
     * Compute canonical subtotal, handling fee (2% capped at 15,000 FCFA), and grand total in FCFA.
     *
     * @param  list<int>  $lineTotalsCents
     * @return array{subtotal_cents: int, service_fee_cents: int, total_cents: int}
     */
    public static function calculateTotalsFromLines(array $lineTotalsCents): array
    {
        $subtotal = array_sum(array_map(fn (int $val): int => max(0, $val), $lineTotalsCents));
        $serviceFee = $subtotal > 0 ? min(15000, (int) round($subtotal * 0.02)) : 0;

        return [
            'subtotal_cents' => $subtotal,
            'service_fee_cents' => $serviceFee,
            'total_cents' => $subtotal + $serviceFee,
        ];
    }

    /**
     * Format an integer FCFA amount cleanly.
     */
    public static function formatFcfa(int $amount): string
    {
        return number_format($amount, 0).' FCFA';
    }

    /**
     * Format the order grand total in FCFA.
     */
    public function formattedTotal(): string
    {
        return self::formatFcfa($this->total_cents);
    }
}
