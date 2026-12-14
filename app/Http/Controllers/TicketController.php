<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Ticket;

class TicketController extends Controller
{
    /** Printable e-tickets for a whole order. */
    public function order(Order $order)
    {
        abort_if($order->user_id !== auth()->id(), 403);

        $tickets = $order->tickets()->with(['event', 'ticketType', 'user', 'order'])->get();
        abort_if($tickets->isEmpty(), 404);

        return view('tickets.show', compact('tickets', 'order'));
    }

    /** A single printable e-ticket. */
    public function show(Ticket $ticket)
    {
        abort_if($ticket->user_id !== auth()->id(), 403);

        $ticket->load(['event', 'ticketType', 'user', 'order']);

        return view('tickets.show', [
            'tickets' => collect([$ticket]),
            'order'   => $ticket->order,
        ]);
    }
}
