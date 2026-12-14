<?php

namespace App\Services;

use App\Models\Event;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Ticket;
use App\Models\TicketType;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * All state changes of an order live here so the customer pages and the
 * admin panel follow exactly the same rules for stock, tickets and refunds.
 */
class OrderService
{
    /**
     * Reserve tickets and create a pending order. Free orders are confirmed at once.
     *
     * @throws DomainException when the requested quantity is no longer available
     */
    public function book(User $user, TicketType $type, int $quantity): Order
    {
        return DB::transaction(function () use ($user, $type, $quantity) {
            // Lock the row so two customers cannot buy the same last tickets.
            $type = TicketType::whereKey($type->id)->lockForUpdate()->firstOrFail();
            $event = Event::whereKey($type->event_id)->lockForUpdate()->firstOrFail();

            if ($event->hasStarted()) {
                throw new DomainException('Booking for this event has closed.');
            }

            if ($type->available_quota < $quantity) {
                throw new DomainException(
                    $type->available_quota > 0
                        ? "Only {$type->available_quota} {$type->name} ticket(s) left."
                        : "{$type->name} tickets are sold out."
                );
            }

            $type->decrement('available_quota', $quantity);
            $event->syncTotals();

            $total = $type->price * $quantity;

            $order = Order::create([
                'user_id'     => $user->id,
                'order_code'  => $this->uniqueCode('STS-', 10, Order::class, 'order_code'),
                'total_price' => $total,
                'status'      => 'pending',
            ]);

            OrderItem::create([
                'order_id'       => $order->id,
                'event_id'       => $event->id,
                'ticket_type_id' => $type->id,
                'quantity'       => $quantity,
                'unit_price'     => $type->price,
                'subtotal'       => $total,
            ]);

            if ($total === 0) {
                $this->markPaid($order, 'free');
            }

            return $order->fresh();
        });
    }

    /**
     * Confirm payment, record it and issue one e-ticket per seat.
     */
    public function markPaid(Order $order, string $method): Order
    {
        return DB::transaction(function () use ($order, $method) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($order->status !== 'pending') {
                throw new DomainException('This order is no longer awaiting payment.');
            }

            $order->update(['status' => 'paid']);

            Payment::updateOrCreate(
                ['order_id' => $order->id],
                [
                    'transaction_id'     => 'DEMO-' . strtoupper(Str::random(12)),
                    'payment_type'       => $method,
                    'transaction_status' => 'success',
                    'raw_response'       => json_encode([
                        'simulated' => true,
                        'amount'    => $order->total_price,
                        'paid_at'   => now()->toIso8601String(),
                    ]),
                ]
            );

            $this->issueTickets($order);

            return $order;
        });
    }

    /**
     * Cancel an unpaid order and put its seats back on sale.
     */
    public function cancel(Order $order): Order
    {
        return DB::transaction(function () use ($order) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($order->status !== 'pending') {
                throw new DomainException('Only unpaid orders can be cancelled. Request a refund instead.');
            }

            $order->update(['status' => 'cancelled', 'cancelled_at' => now()]);
            $this->releaseSeats($order);

            return $order;
        });
    }

    public function requestRefund(Order $order, string $reason): Order
    {
        $order->loadMissing('items.event');

        if (! $order->canRequestRefund()) {
            throw new DomainException('This order cannot be refunded.');
        }

        $order->update([
            'status'              => 'refund_requested',
            'refund_reason'       => $reason,
            'refund_note'         => null,
            'refund_requested_at' => now(),
        ]);

        return $order;
    }

    /**
     * Refund a paid order: tickets become void and the seats go back on sale.
     */
    public function refund(Order $order, ?string $note = null): Order
    {
        return DB::transaction(function () use ($order, $note) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (! in_array($order->status, ['paid', 'refund_requested'], true)) {
                throw new DomainException('Only paid orders can be refunded.');
            }

            $order->update([
                'status'      => 'refunded',
                'refund_note' => $note,
                'refunded_at' => now(),
            ]);

            $order->tickets()->update(['status' => 'cancelled']);
            $order->payment()->update(['transaction_status' => 'refunded']);
            $this->releaseSeats($order);

            return $order;
        });
    }

    public function rejectRefund(Order $order, ?string $note = null): Order
    {
        if ($order->status !== 'refund_requested') {
            throw new DomainException('This order has no open refund request.');
        }

        $order->update(['status' => 'paid', 'refund_note' => $note]);

        return $order;
    }

    private function issueTickets(Order $order): void
    {
        if ($order->tickets()->exists()) {
            return;
        }

        foreach ($order->items()->get() as $item) {
            for ($i = 0; $i < $item->quantity; $i++) {
                Ticket::create([
                    'order_id'       => $order->id,
                    'event_id'       => $item->event_id,
                    'ticket_type_id' => $item->ticket_type_id,
                    'user_id'        => $order->user_id,
                    'ticket_code'    => $this->uniqueCode("STS-{$item->event_id}-", 8, Ticket::class, 'ticket_code'),
                    'status'         => 'unused',
                ]);
            }
        }
    }

    private function releaseSeats(Order $order): void
    {
        foreach ($order->items()->with(['ticketType', 'event'])->get() as $item) {
            if ($item->ticketType) {
                $type = $item->ticketType;
                $type->update([
                    'available_quota' => min($type->quota, $type->available_quota + $item->quantity),
                ]);
            }

            $item->event?->syncTotals();
        }
    }

    private function uniqueCode(string $prefix, int $length, string $model, string $column): string
    {
        do {
            $code = $prefix . strtoupper(Str::random($length));
        } while ($model::where($column, $code)->exists());

        return $code;
    }
}
