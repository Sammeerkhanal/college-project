<?php

use App\Models\Event;
use App\Models\Order;
use App\Models\User;

function admin(): User
{
    return User::factory()->create(['role' => 'admin']);
}

function eventPayload(array $overrides = []): array
{
    return $overrides + [
        'title'        => 'Kathmandu Jazz Evening',
        'category'     => 'concerts',
        'description'  => 'Live jazz.',
        'location'     => 'Patan',
        'event_date'   => now()->addDays(20)->format('Y-m-d\TH:i'),
        'ticket_types' => [
            ['name' => 'General', 'price' => 800, 'quota' => 100],
            ['name' => 'VIP', 'price' => 2500, 'quota' => 20],
        ],
    ];
}

test('customers and guests cannot open the admin panel', function () {
    $this->get('/admin/dashboard')->assertRedirect(route('admin.login'));
    $this->actingAs(User::factory()->create())->get('/admin/users')->assertRedirect(route('admin.login'));
    $this->actingAs(User::factory()->create(), 'admin')->get('/admin/users')->assertForbidden();
});

test('admin pages load', function () {
    $admin = admin();

    foreach (['/admin/dashboard', '/admin/events', '/admin/events/create', '/admin/orders', '/admin/users', '/admin/reports'] as $url) {
        $this->actingAs($admin, 'admin')->get($url)->assertOk();
    }
});

test('admin creates an event with a category and several ticket types', function () {
    $this->actingAs(admin(), 'admin')->post('/admin/events', eventPayload())
        ->assertRedirect(route('admin.events.index'));

    $event = Event::first();
    expect($event->category)->toBe('concerts')
        ->and($event->ticketTypes()->count())->toBe(2)
        ->and($event->price)->toBe(800)          // cheapest type
        ->and($event->quota)->toBe(120)
        ->and($event->available_quota)->toBe(120);
});

test('an event needs a valid category and at least one ticket type', function () {
    $this->actingAs(admin(), 'admin')
        ->post('/admin/events', eventPayload(['category' => 'opera', 'ticket_types' => []]))
        ->assertSessionHasErrors(['category', 'ticket_types']);

    expect(Event::count())->toBe(0);
});

test('editing ticket types keeps sold seats and blocks unsafe changes', function () {
    $admin = admin();
    $this->actingAs($admin, 'admin')->post('/admin/events', eventPayload());
    $event = Event::first();
    [$general, $vip] = [$event->ticketTypes->firstWhere('name', 'General'), $event->ticketTypes->firstWhere('name', 'VIP')];

    // A customer books 5 VIP seats.
    $this->actingAs(User::factory()->create())->post('/orders', [
        'event_id' => $event->id, 'ticket_type_id' => $vip->id, 'quantity' => 5,
    ]);

    // Quota cannot drop below what is already booked...
    $this->actingAs($admin, 'admin')->put(route('admin.events.update', $event), eventPayload(['ticket_types' => [
        ['id' => $general->id, 'name' => 'General', 'price' => 800, 'quota' => 100],
        ['id' => $vip->id, 'name' => 'VIP', 'price' => 2500, 'quota' => 3],
    ]]))->assertSessionHasErrors('ticket_types.1.quota');

    // ...and a type with bookings cannot be removed.
    $this->actingAs($admin, 'admin')->put(route('admin.events.update', $event), eventPayload(['ticket_types' => [
        ['id' => $general->id, 'name' => 'General', 'price' => 800, 'quota' => 100],
    ]]))->assertSessionHasErrors('ticket_types');

    // Raising a quota, changing a price and adding a type all work.
    $this->actingAs($admin, 'admin')->put(route('admin.events.update', $event), eventPayload(['ticket_types' => [
        ['id' => $general->id, 'name' => 'General', 'price' => 900, 'quota' => 100],
        ['id' => $vip->id, 'name' => 'VIP', 'price' => 2500, 'quota' => 30],
        ['name' => 'Student', 'price' => 400, 'quota' => 50],
    ]]))->assertSessionHasNoErrors();

    expect($vip->fresh()->available_quota)->toBe(25)
        ->and($general->fresh()->price)->toBe(900)
        ->and($event->fresh()->ticketTypes()->count())->toBe(3)
        ->and($event->fresh()->price)->toBe(400)
        ->and($event->fresh()->available_quota)->toBe(175);
});

test('an event with bookings cannot be deleted', function () {
    $admin = admin();
    $this->actingAs($admin, 'admin')->post('/admin/events', eventPayload());
    $event = Event::first();
    $this->actingAs(User::factory()->create())->post('/orders', [
        'event_id' => $event->id, 'ticket_type_id' => $event->ticketTypes->first()->id, 'quantity' => 1,
    ]);

    $this->actingAs($admin, 'admin')->delete(route('admin.events.destroy', $event))->assertSessionHas('error');

    expect(Event::count())->toBe(1);
});

test('admin can block a user, who is then unable to log in', function () {
    $user = User::factory()->create();

    $this->actingAs(admin(), 'admin')->patch(route('admin.users.active', $user))->assertSessionHas('success');
    expect($user->fresh()->is_active)->toBeFalse();

    auth('admin')->logout();
    $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
    $this->assertGuest();
});

test('a blocked user who is still signed in gets signed out', function () {
    $user = User::factory()->create(['is_active' => false]);

    $this->actingAs($user)->get('/orders')->assertRedirect(route('login'));
});

test('admin cannot block, demote or delete their own account', function () {
    $admin = admin();

    $this->actingAs($admin, 'admin')->patch(route('admin.users.active', $admin))->assertSessionHas('error');
    $this->actingAs($admin, 'admin')->patch(route('admin.users.role', $admin), ['role' => 'user'])->assertSessionHas('error');
    $this->actingAs($admin, 'admin')->delete(route('admin.users.destroy', $admin))->assertSessionHas('error');

    expect($admin->fresh()->only(['role', 'is_active']))->toBe(['role' => 'admin', 'is_active' => true]);
});

test('sales report counts paid orders only and exports CSV', function () {
    $admin = admin();
    $this->actingAs($admin, 'admin')->post('/admin/events', eventPayload());
    $event = Event::first();
    $general = $event->ticketTypes->firstWhere('name', 'General');
    $user = User::factory()->create();

    // One paid order (2 × 800) and one left unpaid.
    $this->actingAs($user)->post('/orders', ['event_id' => $event->id, 'ticket_type_id' => $general->id, 'quantity' => 2]);
    $this->actingAs($user)->post(route('payment.pay', Order::first()), ['payment_method' => 'esewa']);
    $this->actingAs($user)->post('/orders', ['event_id' => $event->id, 'ticket_type_id' => $general->id, 'quantity' => 1]);

    $this->actingAs($admin, 'admin')->get('/admin/reports')
        ->assertOk()
        ->assertViewHas('summary', fn ($s) => $s['revenue'] === 1600 && $s['tickets'] === 2 && $s['orders'] === 2 && $s['pending'] === 1);

    $csv = $this->actingAs($admin, 'admin')->get('/admin/reports/export');
    $csv->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
    expect($csv->streamedContent())->toContain('Kathmandu Jazz Evening')->toContain('1600');
});
