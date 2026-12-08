<?php

use App\Models\Booking;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo('2026-03-09 08:00');
    fakeCalendar();
});

/**
 * Every key in a decoded JSON document, at any depth.
 *
 * @return array<int, string>
 */
function jsonKeys(mixed $data): array
{
    if (! is_array($data)) {
        return [];
    }

    $keys = [];
    foreach ($data as $key => $value) {
        if (is_string($key)) {
            $keys[] = $key;
        }
        array_push($keys, ...jsonKeys($value));
    }

    return $keys;
}

it('refuses api requests without a token', function () {
    $f = faculty();
    $booking = Booking::factory()->create(['facility_id' => $f->room->id, 'user_id' => $f->staff->id]);

    $this->getJson('/api/v1/bookings')->assertUnauthorized();
    $this->getJson("/api/v1/bookings/{$booking->uuid}")->assertUnauthorized();
});

it("exposes no internal ids and no other person's email", function () {
    $f = faculty();
    $mine = Booking::factory()->at('2026-03-10 10:00', '2026-03-10 11:00')->create(['facility_id' => $f->room->id, 'user_id' => $f->staff->id]);
    Booking::factory()->at('2026-03-10 12:00', '2026-03-10 13:00')->create(['facility_id' => $f->room->id, 'user_id' => $f->student->id]);

    $responses = [
        $this->actingAs($f->staff, 'sanctum')->getJson('/api/v1/bookings')->assertOk(),
        $this->actingAs($f->staff, 'sanctum')->getJson("/api/v1/bookings/{$mine->uuid}")->assertOk(),
        $this->actingAs($f->staff, 'sanctum')->postJson('/api/v1/bookings', bookingPayload($f->room, '2026-03-11 10:00', '2026-03-11 11:00'))->assertCreated(),
    ];

    foreach ($responses as $response) {
        $keys = jsonKeys($response->json());

        expect($keys)->not->toContain('id')
            ->and(array_filter($keys, fn (string $key) => str_ends_with($key, '_id')))->toBeEmpty()
            ->and($response->getContent())->not->toContain($f->student->email);
    }
});

it('creates one booking for a repeated Idempotency-Key and replays the first response', function () {
    $f = faculty();
    $payload = bookingPayload($f->room);

    $first = $this->actingAs($f->staff, 'sanctum')
        ->withHeader('Idempotency-Key', 'b7f1c2de-0001-4a5e-9c1b-3f4e5a6b7c8d')
        ->postJson('/api/v1/bookings', $payload)
        ->assertCreated();

    $second = $this->actingAs($f->staff, 'sanctum')
        ->withHeader('Idempotency-Key', 'b7f1c2de-0001-4a5e-9c1b-3f4e5a6b7c8d')
        ->postJson('/api/v1/bookings', $payload);

    expect(Booking::count())->toBe(1)
        ->and($second->status())->toBe($first->status())
        ->and($second->json())->toBe($first->json());
});

it('throttles the 61st request in a minute', function () {
    $this->freezeTime();
    $f = faculty();

    for ($i = 1; $i <= 60; $i++) {
        $this->actingAs($f->staff, 'sanctum')->getJson('/api/v1/bookings')->assertOk();
    }

    $this->actingAs($f->staff, 'sanctum')->getJson('/api/v1/bookings')->assertTooManyRequests();
});
