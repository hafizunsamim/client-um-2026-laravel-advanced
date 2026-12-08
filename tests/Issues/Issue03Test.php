<?php

use App\Models\Booking;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo('2026-03-09 08:00');
    config(['queue.default' => 'database']);
});

it('leaves one booking and one email when the campus calendar fails and the person tries again', function (string $door) {
    $f = faculty();
    Mail::fake();
    Http::fake(['*/events' => Http::sequence()->push(['error' => 'down'], 503)->whenEmpty(Http::response(['id' => 'cal-1'], 201))]);

    $book = fn () => $door === 'web'
        ? $this->actingAs($f->staff)->post('/bookings', bookingPayload($f->room))
        : $this->actingAs($f->staff, 'sanctum')->postJson('/api/v1/bookings', bookingPayload($f->room));

    $first = $book();

    expect($first->status())->toBeLessThan(500);

    if (Booking::count() === 0) {
        $book();
    }

    workQueues();

    expect(Booking::count())->toBe(1)
        ->and(mailTo($f->staff->email))->toHaveCount(1);
})->with(['web', 'api']);

it('writes to the log instead of calling the campus calendar when the driver is log', function () {
    config(['services.calendar.driver' => 'log']);
    $f = faculty();
    fakeCalendar();
    $lines = new ArrayObject;
    Event::listen(fn (MessageLogged $event) => $lines->append($event->message.' '.json_encode($event->context)));

    $this->actingAs($f->staff)->post('/bookings', bookingPayload($f->room))->assertRedirect();
    workQueues();

    Http::assertNothingSent();
    expect(collect($lines)->contains(fn (string $line) => str_contains($line, Booking::sole()->uuid)))->toBeTrue();
});
