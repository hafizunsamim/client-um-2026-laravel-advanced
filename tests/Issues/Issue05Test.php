<?php

use App\Models\Booking;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->travelTo('2026-03-09 08:00'));

it('refuses to approve a booking that was already cancelled or rejected', function (string $status) {
    $f = faculty();
    $booking = Booking::factory()->create(['facility_id' => $f->room->id, 'user_id' => $f->staff->id, 'status' => $status]);

    $this->actingAs($f->admin)->post("/admin/approvals/{$booking->uuid}/approve");

    expect($booking->fresh()->status)->toBe($status);
})->with(['cancelled', 'rejected']);

it("refuses a decision from another faculty's admin", function () {
    $computing = faculty('Faculty of Computing');
    $engineering = faculty('Faculty of Engineering');
    $booking = Booking::factory()->pending()->create(['facility_id' => $computing->room->id, 'user_id' => $computing->staff->id]);

    $response = $this->actingAs($engineering->admin)->post("/admin/approvals/{$booking->uuid}/approve");

    expect($response->status())->toBeIn([403, 404])
        ->and($booking->fresh()->status)->toBe('pending');
});

it('needs a reason to reject, and shows it on the booking page', function () {
    $f = faculty();
    $booking = Booking::factory()->pending()->create(['facility_id' => $f->room->id, 'user_id' => $f->staff->id]);

    $this->actingAs($f->admin)->post("/admin/approvals/{$booking->uuid}/reject")->assertSessionHasErrors('reason');
    expect($booking->fresh()->status)->toBe('pending');

    $this->actingAs($f->admin)->post("/admin/approvals/{$booking->uuid}/reject", ['reason' => 'Aircond under repair']);
    expect($booking->fresh()->status)->toBe('rejected');

    $this->actingAs($f->staff)->get("/bookings/{$booking->uuid}")->assertOk()->assertSee('Aircond under repair');
});

it('keeps a history of who changed the status and when', function () {
    $f = faculty();
    $booking = Booking::factory()->pending()->create([
        'facility_id' => $f->room->id, 'user_id' => $f->staff->id,
        'starts_at' => '2026-03-12 10:00', 'ends_at' => '2026-03-12 11:00',
    ]);

    $this->travelTo('2026-03-09 09:17');
    $this->actingAs($f->admin)->post("/admin/approvals/{$booking->uuid}/approve");

    $this->travelTo('2026-03-10 14:43');
    $this->actingAs($f->staff)->post("/bookings/{$booking->uuid}/cancel");

    $this->actingAs($f->staff)->get("/bookings/{$booking->uuid}")->assertOk()
        ->assertSee($f->admin->name)
        ->assertSee('09:17')
        ->assertSee('14:43');
});

it('emails the decision to the person who booked, once', function () {
    $f = faculty();
    $booking = Booking::factory()->pending()->create(['facility_id' => $f->room->id, 'user_id' => $f->staff->id]);
    Mail::fake();

    $this->actingAs($f->admin)->post("/admin/approvals/{$booking->uuid}/approve");
    $this->actingAs($f->admin)->post("/admin/approvals/{$booking->uuid}/approve");

    $mails = mailTo($f->staff->email);

    expect($mails)->toHaveCount(1)
        ->and(strtolower($mails->first()->render()))->toContain('approved');
});
