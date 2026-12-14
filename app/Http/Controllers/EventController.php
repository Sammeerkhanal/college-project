<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Ticket;
use App\Models\TicketType;
use App\Services\OrderService;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EventController extends Controller
{
    public function home()
    {
        $events = Event::where('event_date', '>=', now())
            ->orderBy('event_date', 'asc')
            ->paginate(6);

        $totalEvents  = Event::count();
        $totalTickets = Ticket::count();
        $categoryCounts = Event::where('event_date', '>=', now())
            ->selectRaw('category, count(*) as total')
            ->groupBy('category')
            ->pluck('total', 'category');

        return view('welcome', compact('events', 'totalEvents', 'totalTickets', 'categoryCounts'));
    }

    public function index(Request $request)
    {
        $query = Event::query();

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('title', 'like', '%' . $request->search . '%')
                  ->orWhere('location', 'like', '%' . $request->search . '%');
            });
        }

        if ($request->filled('category') && array_key_exists($request->category, config('sajilo.categories'))) {
            $query->where('category', $request->category);
        }

        if ($request->status === 'available') {
            $query->where('available_quota', '>', 0);
        } elseif ($request->status === 'full') {
            $query->where('available_quota', '<=', 0);
        }

        $events = $query->orderBy('event_date', 'asc')->paginate(9)->withQueryString();

        return view('events.index', compact('events'));
    }

    public function show(Event $event)
    {
        $event->load('ticketTypes');

        return view('events.show', compact('event'));
    }

    /**
     * Live seat availability, polled by the event page (AJAX).
     */
    public function availability(Event $event)
    {
        $event->load('ticketTypes');

        return response()->json([
            'available' => $event->ticketTypes->sum('available_quota'),
            'quota'     => $event->ticketTypes->sum('quota'),
            'types'     => $event->ticketTypes->map(fn (TicketType $type) => [
                'id'        => $type->id,
                'available' => $type->available_quota,
                'quota'     => $type->quota,
            ])->values(),
        ]);
    }

    public function book(Request $request, OrderService $orders)
    {
        $data = $request->validate([
            'event_id'       => 'required|exists:events,id',
            'ticket_type_id' => [
                'required',
                Rule::exists('ticket_types', 'id')->where('event_id', $request->input('event_id')),
            ],
            'quantity'       => 'required|integer|min:1|max:' . config('sajilo.max_per_order'),
        ], [
            'ticket_type_id.required' => 'Please choose a ticket type.',
            'ticket_type_id.exists'   => 'That ticket type is not available for this event.',
        ]);

        try {
            $order = $orders->book($request->user(), TicketType::findOrFail($data['ticket_type_id']), (int) $data['quantity']);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        if ($order->status === 'paid') {
            return redirect()->route('orders.show', $order)
                ->with('success', 'Booking confirmed! Your free tickets are ready.');
        }

        return redirect()->route('payment.show', $order)
            ->with('success', 'Tickets reserved. Complete the payment to confirm your booking.');
    }
}
