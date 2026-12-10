<?php

use App\Models\Booking;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo('2026-03-09 08:00');
    fakeCalendar();
});

/**
 * Broadcasts sent on a faculty's channel, private or presence.
 */
function facultyBroadcasts(Tenant $tenant): Collection
{
    return broadcastsOn("private-tenant.{$tenant->uuid}")->merge(broadcastsOn("presence-tenant.{$tenant->uuid}"));
}

it("broadcasts a new booking on the faculty's channel", function () {
    $f = faculty();
    $other = faculty('Faculty of Engineering');

    $this->actingAs($f->staff)->post('/bookings', bookingPayload($f->room))->assertSessionHasNoErrors();

    $broadcasts = facultyBroadcasts($f->tenant);

    expect($broadcasts)->not->toBeEmpty()
        ->and(json_encode($broadcasts->first()['payload']))->toContain(Booking::sole()->uuid)
        ->and(facultyBroadcasts($other->tenant))->toBeEmpty();
});

it("broadcasts a cancellation on the faculty's channel", function () {
    $f = faculty();
    $booking = Booking::factory()->at('2026-03-10 10:00', '2026-03-10 11:00')->create([
        'facility_id' => $f->room->id, 'user_id' => $f->staff->id,
    ]);

    $this->actingAs($f->staff)->post("/bookings/{$booking->uuid}/cancel")->assertRedirect();

    $broadcasts = facultyBroadcasts($f->tenant);

    expect($broadcasts)->not->toBeEmpty()
        ->and(json_encode($broadcasts->last()['payload']))->toContain($booking->uuid);
});

it("lets only the faculty's own users join its channel", function () {
    $f = faculty();
    $other = faculty('Faculty of Engineering');
    $join = ['channel_name' => "private-tenant.{$f->tenant->uuid}", 'socket_id' => '1234.5678'];

    $this->actingAs($f->student)->post('/broadcasting/auth', $join)->assertOk();
    $this->actingAs($other->staff)->post('/broadcasting/auth', $join)->assertForbidden();
});
