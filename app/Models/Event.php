<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Event extends Model
{
    protected $fillable = [
        'title',
        'slug',
        'category',
        'image',
        'description',
        'location',
        'event_date',
        'price',
        'quota',
        'available_quota',
        'created_by',
    ];
    
    protected static function booted(): void
    {
        static::creating(function ($event) {
            $event->slug = Str::slug($event->title) . '-' . uniqid();
        });

        static::updating(function ($event) {
            if ($event->isDirty('title')) {
                $event->slug = Str::slug($event->title) . '-' . uniqid();
            }
        });
    }

    protected function casts(): array
    {
        return [
            'event_date' => 'datetime',
        ];
    }

    public function ticketTypes()
    {
        return $this->hasMany(TicketType::class)->orderBy('price');
    }

    /**
     * Keep the event's own price / quota columns in step with its ticket types:
     * price is the cheapest type ("from" price), quotas are the totals.
     */
    public function syncTotals(): void
    {
        $types = $this->ticketTypes()->get();

        $this->forceFill([
            'price'           => (int) $types->min('price'),
            'quota'           => (int) $types->sum('quota'),
            'available_quota' => (int) $types->sum('available_quota'),
        ])->saveQuietly();
    }

    public function hasStarted(): bool
    {
        return $this->event_date !== null && $this->event_date->isPast();
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function tickets()
    {
        return $this->hasMany(Ticket::class);
    }
}
