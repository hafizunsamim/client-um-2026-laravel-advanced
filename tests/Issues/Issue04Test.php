<?php

use App\Models\Booking;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

it("returns 404 for another faculty's facility and booking on the web", function () {
    $computing = faculty('Faculty of Computing');
    $engineering = faculty('Faculty of Engineering');
    $booking = Booking::factory()->create(['facility_id' => $engineering->room->id, 'user_id' => $engineering->staff->id]);

    $this->actingAs($computing->staff)->get("/facilities/{$engineering->room->uuid}")->assertNotFound();
    $this->actingAs($computing->staff)->get("/bookings/{$booking->uuid}")->assertNotFound();
});

it("returns 404 for another faculty's booking through the api", function () {
    $computing = faculty('Faculty of Computing');
    $engineering = faculty('Faculty of Engineering');
    $booking = Booking::factory()->create(['facility_id' => $engineering->room->id, 'user_id' => $engineering->staff->id]);

    $this->actingAs($computing->staff, 'sanctum')
        ->getJson("/api/v1/bookings/{$booking->uuid}")
        ->assertNotFound();
});

it("counts only the faculty's own bookings in the nightly usage report", function () {
    $this->travelTo('2026-03-10 06:00');
    $computing = faculty('Faculty of Computing');
    $engineering = faculty('Faculty of Engineering');

    foreach ([[$computing, 2], [$engineering, 3]] as [$faculty, $count]) {
        Booking::factory()->count($count)->sequence(fn ($sequence) => [
            'starts_at' => '2026-03-09 '.(9 + $sequence->index).':00',
            'ends_at' => '2026-03-09 '.(10 + $sequence->index).':00',
        ])->create(['facility_id' => $faculty->room->id, 'user_id' => $faculty->staff->id]);
    }

    Mail::fake();

    $this->artisan('reports:usage')->assertSuccessful();

    $computingReport = mailTo($computing->admin->email);
    $engineeringReport = mailTo($engineering->admin->email);

    expect($computingReport)->toHaveCount(1)
        ->and($computingReport->first()->render())->toContain('2 bookings')
        ->and($engineeringReport)->toHaveCount(1)
        ->and($engineeringReport->first()->render())->toContain('3 bookings');
});
