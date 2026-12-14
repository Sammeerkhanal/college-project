<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $fillable = [
        'user_id',
        'order_code',
        'total_price',
        'status',
        'refund_reason',
        'refund_note',
        'refund_requested_at',
        'refunded_at',
        'cancelled_at',
    ];

    public const STATUSES = [
        'pending'          => 'Pending',
        'paid'             => 'Paid',
        'cancelled'        => 'Cancelled',
        'refund_requested' => 'Refund requested',
        'refunded'         => 'Refunded',
    ];

    protected function casts(): array
    {
        return [
            'refund_requested_at' => 'datetime',
            'refunded_at'         => 'datetime',
            'cancelled_at'        => 'datetime',
        ];
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }

    public function statusIcon(): string
    {
        return match ($this->status) {
            'pending'          => '⏳',
            'paid'             => '✅',
            'refund_requested' => '↩️',
            'refunded'         => '💸',
            default            => '❌',
        };
    }

    /** A customer may cancel an order that has not been paid yet. */
    public function canBeCancelled(): bool
    {
        return $this->status === 'pending';
    }

    /** A paid order can be refunded until its (earliest) event starts. */
    public function canRequestRefund(): bool
    {
        if ($this->status !== 'paid') {
            return false;
        }

        return ! $this->items->contains(fn ($item) => $item->event && $item->event->hasStarted());
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payment()
    {
        return $this->hasOne(Payment::class);
    }

    public function tickets()
    {
        return $this->hasMany(Ticket::class);
    }
}
