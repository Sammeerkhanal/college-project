<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\TicketType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class EventController extends Controller
{
    public function index(Request $request)
    {
        $query = Event::withCount('ticketTypes')->latest();

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        $events = $query->paginate(10)->withQueryString();

        return view('admin.events.index', compact('events'));
    }

    public function create()
    {
        return view('admin.events.create');
    }

    public function store(Request $request)
    {
        $validated = $this->validateEvent($request);

        $event = DB::transaction(function () use ($request, $validated) {
            $data = collect($validated)->except(['image', 'ticket_types'])->all();
            $data['created_by'] = auth('admin')->id() ?? auth()->id();
            $data['price'] = 0;
            $data['quota'] = 0;
            $data['available_quota'] = 0;

            if ($request->hasFile('image')) {
                $data['image'] = $request->file('image')->store('events', 'public');
            }

            $event = Event::create($data);

            foreach ($validated['ticket_types'] as $type) {
                $event->ticketTypes()->create([
                    'name'            => $type['name'],
                    'price'           => $type['price'],
                    'quota'           => $type['quota'],
                    'available_quota' => $type['quota'],
                ]);
            }

            $event->syncTotals();

            return $event;
        });

        return redirect()->route('admin.events.index')
            ->with('success', "Event \"{$event->title}\" created successfully.");
    }

    public function edit(Event $event)
    {
        $event->load('ticketTypes');

        return view('admin.events.edit', compact('event'));
    }

    public function update(Request $request, Event $event)
    {
        $validated = $this->validateEvent($request);

        DB::transaction(function () use ($request, $validated, $event) {
            $data = collect($validated)->except(['image', 'ticket_types'])->all();

            if ($request->input('remove_image') == '1' && $event->image) {
                Storage::disk('public')->delete($event->image);
                $data['image'] = null;
            }

            if ($request->hasFile('image')) {
                if ($event->image) {
                    Storage::disk('public')->delete($event->image);
                }
                $data['image'] = $request->file('image')->store('events', 'public');
            }

            $event->update($data);
            $this->syncTicketTypes($event, $validated['ticket_types']);
            $event->syncTotals();
        });

        return redirect()->route('admin.events.index')
            ->with('success', 'Event updated successfully.');
    }

    public function destroy(Event $event)
    {
        if ($event->orderItems()->exists()) {
            return back()->with('error', 'This event already has bookings and cannot be deleted.');
        }

        if ($event->image) {
            Storage::disk('public')->delete($event->image);
        }

        $event->delete();

        return redirect()->route('admin.events.index')
            ->with('success', 'Event deleted successfully.');
    }

    private function validateEvent(Request $request): array
    {
        return $request->validate([
            'title'                => 'required|string|max:255',
            'category'             => ['required', Rule::in(array_keys(config('sajilo.categories')))],
            'description'          => 'required|string',
            'location'             => 'required|string|max:255',
            'event_date'           => 'required|date',
            'image'                => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'ticket_types'         => 'required|array|min:1|max:10',
            'ticket_types.*.id'    => 'nullable|integer',
            'ticket_types.*.name'  => 'required|string|max:60|distinct:ignore_case',
            'ticket_types.*.price' => 'required|integer|min:0',
            'ticket_types.*.quota' => 'required|integer|min:1',
        ], [
            'ticket_types.required'         => 'Add at least one ticket type.',
            'ticket_types.*.name.required'  => 'Every ticket type needs a name.',
            'ticket_types.*.name.distinct'  => 'Ticket type names must be different.',
            'ticket_types.*.price.required' => 'Every ticket type needs a price (0 for free).',
            'ticket_types.*.quota.required' => 'Every ticket type needs a quota.',
            'ticket_types.*.quota.min'      => 'Ticket type quota must be at least 1.',
        ]);
    }

    /**
     * Update, add and remove ticket types without ever losing tickets that were already sold.
     */
    private function syncTicketTypes(Event $event, array $rows): void
    {
        $existing = $event->ticketTypes()->get()->keyBy('id');
        $keptIds = [];

        foreach ($rows as $index => $row) {
            $type = isset($row['id']) ? $existing->get((int) $row['id']) : null;

            if (! $type) {
                $keptIds[] = $event->ticketTypes()->create([
                    'name'            => $row['name'],
                    'price'           => $row['price'],
                    'quota'           => $row['quota'],
                    'available_quota' => $row['quota'],
                ])->id;
                continue;
            }

            $sold = $type->sold();

            if ($row['quota'] < $sold) {
                throw ValidationException::withMessages([
                    "ticket_types.$index.quota" => "{$type->name}: {$sold} ticket(s) are already booked, so the quota cannot go below {$sold}.",
                ]);
            }

            $type->update([
                'name'            => $row['name'],
                'price'           => $row['price'],
                'quota'           => $row['quota'],
                'available_quota' => $row['quota'] - $sold,
            ]);
            $keptIds[] = $type->id;
        }

        foreach ($existing->except($keptIds) as $removed) {
            if ($removed->orderItems()->exists()) {
                throw ValidationException::withMessages([
                    'ticket_types' => "\"{$removed->name}\" already has bookings and cannot be removed.",
                ]);
            }

            $removed->delete();
        }
    }
}
