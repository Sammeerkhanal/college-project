<?php

use App\Models\Event;
use App\Models\Order;
use App\Models\TicketType;
use App\Models\User;

/**
 * Create an event with the given ticket types: ['General' => [price, quota], ...].
 */
function makeEvent(array $types = ['General' => [500, 10]], array $attributes = []): Event
{
    $admin = User::factory()->create(['role' => 'admin']);

    $event = Event::create($attributes + [
        'title'           => 'Test Concert',
        'category'        => 'concerts',
        'description'     => 'A test event.',
        'location'        => 'Kathmandu',
        'event_date'      => now()->addDays(10),
        'price'           => 0,
        'quota'           => 0,
        'available_quota' => 0,
        'created_by'      => $admin->id,
    ]);

    foreach ($types as $name => [$price, $quota]) {
        $event->ticketTypes()->create(['name' => $name, 'price' => $price, 'quota' => $quota, 'available_quota' => $quota]);
    }

    $event->syncTotals();

    return $event->fresh();
}

function book(User $user, TicketType $type, int $quantity = 1)
{
    return test()->actingAs($user)->post('/orders', [
        'event_id'       => $type->event_id,
        'ticket_type_id' => $type->id,
        'quantity'       => $quantity,
    ]);
}

test('events can be browsed by category', function () {
    makeEvent(attributes: ['title' => 'Rock Night', 'category' => 'concerts']);
    makeEvent(attributes: ['title' => 'Football Final', 'category' => 'sports']);

    $this->get('/events?category=sports')
        ->assertOk()
        ->assertSee('Football Final')
        ->assertDontSee('Rock Night');
});

test('the event page lists every ticket type with its price', function () {
    $event = makeEvent(['General' => [500, 10], 'VIP' => [2000, 5]]);

    $this->get(route('events.show', $event))
        ->assertOk()
        ->assertSee('General')->assertSee('Rs. 500')
        ->assertSee('VIP')->assertSee('Rs. 2,000');
});

test('availability endpoint reports live seat counts', function () {
    $event = makeEvent(['General' => [500, 10], 'VIP' => [2000, 5]]);
    book(User::factory()->create(), $event->ticketTypes->firstWhere('name', 'VIP'), 2);

    $this->getJson(route('events.availability', $event))
        ->assertOk()
        ->assertJsonPath('available', 13)
        ->assertJsonPath('quota', 15);
});

test('booking reserves seats of the chosen ticket type and sends the user to payment', function () {
    $event = makeEvent(['General' => [500, 10], 'VIP' => [2000, 5]]);
    $vip = $event->ticketTypes->firstWhere('name', 'VIP');
    $user = User::factory()->create();

    $response = book($user, $vip, 2);

    $order = Order::first();
    $response->assertRedirect(route('payment.show', $order));

    expect($order->status)->toBe('pending')
        ->and($order->total_price)->toBe(4000)
        ->and($vip->fresh()->available_quota)->toBe(3)
        ->and($event->fresh()->available_quota)->toBe(13)
        ->and($order->tickets()->count())->toBe(0);
});

test('a user cannot book more tickets than are left', function () {
    $event = makeEvent(['General' => [500, 2]]);

    book(User::factory()->create(), $event->ticketTypes->first(), 3)->assertSessionHas('error');

    expect(Order::count())->toBe(0)
        ->and($event->ticketTypes->first()->fresh()->available_quota)->toBe(2);
});

test('a ticket type from another event is rejected', function () {
    $event = makeEvent();
    $other = makeEvent();

    $this->actingAs(User::factory()->create())->post('/orders', [
        'event_id'       => $event->id,
        'ticket_type_id' => $other->ticketTypes->first()->id,
        'quantity'       => 1,
    ])->assertSessionHasErrors('ticket_type_id');
});

test('booking is closed once the event has started', function () {
    $event = makeEvent(attributes: ['event_date' => now()->subHour()]);

    book(User::factory()->create(), $event->ticketTypes->first())->assertSessionHas('error');

    expect(Order::count())->toBe(0);
});

test('demo payment marks the order paid and issues one e-ticket per seat', function () {
    $event = makeEvent();
    $user = User::factory()->create();
    book($user, $event->ticketTypes->first(), 3);
    $order = Order::first();

    $this->actingAs($user)->get(route('payment.show', $order))->assertOk()->assertSee('Demo payment');

    $this->actingAs($user)->post(route('payment.pay', $order), ['payment_method' => 'esewa'])
        ->assertRedirect(route('orders.show', $order));

    $order->refresh();
    expect($order->status)->toBe('paid')
        ->and($order->tickets()->count())->toBe(3)
        ->and($order->payment->payment_type)->toBe('esewa')
        ->and($order->payment->transaction_status)->toBe('success');

    $this->actingAs($user)->get(route('orders.tickets', $order))->assertOk()->assertSee($order->tickets->first()->ticket_code);
    $this->actingAs($user)->get(route('tickets.show', $order->tickets->first()))->assertOk()->assertSee('<svg', false);
});

test('free tickets are confirmed immediately without payment', function () {
    $event = makeEvent(['Free Entry' => [0, 10]]);
    $user = User::factory()->create();

    book($user, $event->ticketTypes->first(), 2);

    $order = Order::first();
    expect($order->status)->toBe('paid')->and($order->tickets()->count())->toBe(2);
});

test('a pending order can be cancelled and its seats are released', function () {
    $event = makeEvent();
    $user = User::factory()->create();
    book($user, $event->ticketTypes->first(), 4);
    $order = Order::first();

    $this->actingAs($user)->post(route('orders.cancel', $order))->assertRedirect(route('orders.show', $order));

    expect($order->fresh()->status)->toBe('cancelled')
        ->and($event->ticketTypes->first()->fresh()->available_quota)->toBe(10)
        ->and($event->fresh()->available_quota)->toBe(10);
});

test('users cannot see, pay for or cancel orders of other users', function () {
    $event = makeEvent();
    book(User::factory()->create(), $event->ticketTypes->first());
    $order = Order::first();
    $stranger = User::factory()->create();

    $this->actingAs($stranger)->get(route('orders.show', $order))->assertForbidden();
    $this->actingAs($stranger)->post(route('payment.pay', $order), ['payment_method' => 'esewa'])->assertForbidden();
    $this->actingAs($stranger)->post(route('orders.cancel', $order))->assertForbidden();

    expect($order->fresh()->status)->toBe('pending');
});

test('refund flow: customer requests, admin approves, tickets are voided and seats return', function () {
    $event = makeEvent();
    $type = $event->ticketTypes->first();
    $user = User::factory()->create();
    $admin = User::factory()->create(['role' => 'admin']);
    book($user, $type, 2);
    $order = Order::first();
    $this->actingAs($user)->post(route('payment.pay', $order), ['payment_method' => 'khalti']);

    $this->actingAs($user)->post(route('orders.refund', $order), ['refund_reason' => 'Change of plans'])
        ->assertRedirect(route('orders.show', $order));
    expect($order->fresh()->status)->toBe('refund_requested')
        ->and($type->fresh()->available_quota)->toBe(8);

    $this->actingAs($admin, 'admin')
        ->patch(route('admin.orders.status', $order), ['action' => 'refund', 'note' => 'Approved'])
        ->assertSessionHas('success');

    $order->refresh();
    expect($order->status)->toBe('refunded')
        ->and($order->tickets()->where('status', 'cancelled')->count())->toBe(2)
        ->and($order->payment->transaction_status)->toBe('refunded')
        ->and($type->fresh()->available_quota)->toBe(10);
});

test('admin can reject a refund request and the order stays paid', function () {
    $event = makeEvent();
    $user = User::factory()->create();
    $admin = User::factory()->create(['role' => 'admin']);
    book($user, $event->ticketTypes->first());
    $order = Order::first();
    $this->actingAs($user)->post(route('payment.pay', $order), ['payment_method' => 'card']);
    $this->actingAs($user)->post(route('orders.refund', $order), ['refund_reason' => 'Cannot attend']);

    $this->actingAs($admin, 'admin')
        ->patch(route('admin.orders.status', $order), ['action' => 'reject_refund', 'note' => 'Too late']);

    $order->refresh();
    expect($order->status)->toBe('paid')
        ->and($order->refund_note)->toBe('Too late')
        ->and($order->tickets()->where('status', 'unused')->count())->toBe(1);
});

test('refunds cannot be requested after the event has started', function () {
    $event = makeEvent();
    $user = User::factory()->create();
    book($user, $event->ticketTypes->first());
    $order = Order::first();
    $this->actingAs($user)->post(route('payment.pay', $order), ['payment_method' => 'esewa']);

    $event->update(['event_date' => now()->subDay()]);

    $this->actingAs($user)->post(route('orders.refund', $order), ['refund_reason' => 'Changed my mind'])
        ->assertSessionHas('error');

    expect($order->fresh()->status)->toBe('paid');
});
