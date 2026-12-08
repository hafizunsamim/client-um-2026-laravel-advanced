<?php

use App\Models\Booking;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;

// The racing requests run in separate processes, so test data has to be committed.
uses(DatabaseTruncation::class);

beforeEach(function () {
    $this->travelTo('2026-03-09 08:00');
    fakeCalendar();
});

afterEach(fn () => emptyTables());

it('lets exactly one of two simultaneous bookings for the same slot through', function () {
    $f = faculty();
    $payload = bookingPayload($f->room);

    $book = function (User $user) use ($payload): bool {
        $response = $this->actingAs($user)->post('/bookings', $payload);

        return $response->isRedirect() && ! session()->has('errors');
    };

    $results = concurrently(fn () => $book($f->staff), fn () => $book($f->student));

    expect(Booking::where('facility_id', $f->room->id)->active()->count())->toBe(1)
        ->and(array_filter($results, fn ($succeeded) => $succeeded === true))->toHaveCount(1);
});

it('serves the dashboard stats from cache on repeat visits', function () {
    $f = faculty();
    Booking::factory()->at('2026-03-10 10:00', '2026-03-10 11:00')->create(['facility_id' => $f->room->id, 'user_id' => $f->staff->id]);

    $this->actingAs($f->admin)->get('/admin/dashboard')->assertOk();

    $queries = bookingQueriesDuring(function () use ($f) {
        $response = $this->actingAs($f->admin)->get('/admin/dashboard')->assertOk();
        expect(dashboardStat($response, 'Bookings this week'))->toBe(1);
    });

    expect($queries)->toBe(0);
});

it('shows correct dashboard stats right after a new booking', function () {
    $f = faculty();
    Booking::factory()->at('2026-03-10 10:00', '2026-03-10 11:00')->create(['facility_id' => $f->room->id, 'user_id' => $f->staff->id]);

    $before = $this->actingAs($f->admin)->get('/admin/dashboard')->assertOk();
    expect(dashboardStat($before, 'Bookings this week'))->toBe(1);

    $this->actingAs($f->admin)
        ->post('/bookings', bookingPayload($f->room, '2026-03-11 10:00', '2026-03-11 11:00'))
        ->assertSessionHasNoErrors();

    $after = $this->actingAs($f->admin)->get('/admin/dashboard')->assertOk();
    expect(dashboardStat($after, 'Bookings this week'))->toBe(2);

    $queries = bookingQueriesDuring(fn () => $this->actingAs($f->admin)->get('/admin/dashboard')->assertOk());
    expect($queries)->toBe(0);
});
