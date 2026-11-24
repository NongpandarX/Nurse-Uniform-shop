<?php

namespace App\Models;

use App\Models\Traits\BranchScoped;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Order extends Model
{
    use HasFactory, BranchScoped;

    protected $fillable = [
        'order_no',
        'branch_id',
        'user_id',
        'total_amount',
        'total_items',
        'payment_method',
        'status',
        'paid_at',
        'note',
    ];

    protected $casts = [
        'total_amount' => 'decimal:2',
        'total_items' => 'integer',
        'paid_at' => 'datetime',
    ];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function movements(): MorphMany
    {
        return $this->morphMany(StockMovement::class, 'ref');
    }

    /**
     * Scope บิลที่ชำระเงินสำเร็จแล้ว
     */
    public function scopePaid(Builder $query): Builder
    {
        return $query->where('status', 'paid');
    }

    /**
     * Scope บิลในเดือนและปีที่ระบุ (เช่น '2026-11')
     */
    public function scopeInMonth(Builder $query, string $yearMonth): Builder
    {
        $start = Carbon::parse($yearMonth . '-01')->startOfMonth();
        $end = $start->copy()->endOfMonth();

        return $query->whereBetween('paid_at', [$start, $end]);
    }

    /**
     * Scope บิลของวันนี้
     */
    public function scopeToday(Builder $query): Builder
    {
        return $query->whereDate('paid_at', Carbon::today());
    }
}

