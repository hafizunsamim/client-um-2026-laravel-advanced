<?php

use App\Models\Booking;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo('2026-03-09 08:00');
    config(['queue.default' => 'database']);
});

function workTheQueue(): void
{
    test()->artisan('queue:work', ['--stop-when-empty' => true, '--tries' => 3]);
}

it('confirms a booking without sending mail or calling the calendar during the request', function () {
    $f = faculty();
    Mail::fake();
    fakeCalendar();

    $this->actingAs($f->staff)
        ->post('/bookings', bookingPayload($f->room))
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    expect(Mail::sent(fn (Mailable $mail) => true))->toBeEmpty();
    Http::assertNothingSent();

    workTheQueue();

    expect(mailTo($f->staff->email))->toHaveCount(1);
    Http::assertSentCount(1);
});

it('keeps the booking and retries the calendar when the calendar is down', function () {
    $f = faculty();
    Mail::fake();
    Http::fake(['*/events' => Http::sequence()
        ->push(['message' => 'Service unavailable'], 503)
        ->push(['id' => 'cal-1'], 201)]);

    $this->actingAs($f->staff)
        ->post('/bookings', bookingPayload($f->room))
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    expect(Booking::count())->toBe(1);

    workTheQueue();
    $this->travel(1)->hour();
    workTheQueue();

    Http::assertSentCount(2);
    expect(Booking::sole()->status)->toBe('pending');
});

it('sends each reminder once when the reminder command runs twice', function () {
    $f = faculty();
    Booking::factory()->at('2026-03-09 14:00', '2026-03-09 15:00')->create(['facility_id' => $f->room->id, 'user_id' => $f->staff->id]);
    Booking::factory()->at('2026-03-09 19:00', '2026-03-09 20:00')->create(['facility_id' => $f->hall->id, 'user_id' => $f->student->id]);
    Mail::fake();

    $this->artisan('bookings:send-reminders')->assertSuccessful();
    workTheQueue();
    $this->travel(1)->hour();
    $this->artisan('bookings:send-reminders')->assertSuccessful();
    workTheQueue();

    expect(mailTo($f->staff->email))->toHaveCount(1)
        ->and(mailTo($f->student->email))->toHaveCount(1);
});
