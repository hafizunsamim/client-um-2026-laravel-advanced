<?php

use App\Models\Booking;

it('lets staff book a room for tomorrow morning', function () {
    $this->travelTo('2026-03-09 09:00'); // a Monday, so tomorrow is a weekday
    fakeCalendar();
    $f = faculty();
    $tomorrow = now()->addDay()->setTime(10, 0);

    $this->actingAs($f->staff)
        ->post('/bookings', bookingPayload($f->room, $tomorrow->format('Y-m-d H:i'), $tomorrow->addHour()->format('Y-m-d H:i')))
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    expect(Booking::count())->toBe(1);
})->group('nightly');
