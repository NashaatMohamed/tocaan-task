<?php

declare(strict_types=1);

namespace App\Domain\Order\Models;

use App\Domain\Order\Enums\OrderStatus;
use App\Domain\Payment\Models\Payment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

use Database\Factories\OrderFactory;

class Order extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected static function newFactory(): OrderFactory
    {
        return OrderFactory::new();
    }

    protected $table = 'orders';

    protected $fillable = [
        'user_id',
        'status',
        'currency',
        'total_amount',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'status'       => OrderStatus::class,
            'total_amount' => 'decimal:2',
        ];
    }

    // ─── Relationships ────────────────────────────────────────────────────────

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    // ─── Computed Properties ──────────────────────────────────────────────────

    public function totalPaid(): float
    {
        return (float) $this->payments()
            ->where('status', \App\Domain\Payment\Enums\PaymentStatus::Completed->value)
            ->sum('amount');
    }

    public function remainingBalance(): float
    {
        return max(0.0, (float) $this->total_amount - $this->totalPaid());
    }

    public function isPaid(): bool
    {
        return $this->remainingBalance() === 0.0;
    }

    // ─── Scopes ───────────────────────────────────────────────────────────────

    public function scopeForUser(\Illuminate\Database\Eloquent\Builder $query, int $userId): \Illuminate\Database\Eloquent\Builder
    {
        return $query->where('user_id', $userId);
    }

    public function scopeByStatus(\Illuminate\Database\Eloquent\Builder $query, OrderStatus $status): \Illuminate\Database\Eloquent\Builder
    {
        return $query->where('status', $status->value);
    }
}
