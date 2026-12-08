<?php

use App\Models\Booking;
use App\Models\Facility;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\Support\RecordingBroadcaster;

// The race test runs requests in separate processes, so test data has to be committed.
uses(DatabaseTruncation::class);

beforeEach(function () {
    $this->travelTo('2026-03-09 08:00');
    fakeCalendar();
});

afterEach(fn () => emptyTables());

/**
 * @return array<string, string>
 */
function tuesdayTenToEleven(Facility $facility): array
{
    return ['facility' => $facility->uuid, 'starts_at' => '2026-03-10 10:00', 'ends_at' => '2026-03-10 11:00'];
}

function bookedSlot(object $faculty): Booking
{
    return Booking::factory()->at('2026-03-10 10:00', '2026-03-10 11:00')->create([
        'facility_id' => $faculty->room->id, 'user_id' => $faculty->staff->id,
    ]);
}

/**
 * @return Collection<int, Booking>
 */
function slotHolders(Facility $facility): Collection
{
    return Booking::where('facility_id', $facility->id)
        ->where('starts_at', '2026-03-10 10:00:00')
        ->active()
        ->get();
}

it('lets a user join the waitlist for a taken slot', function () {
    $f = faculty();
    bookedSlot($f);

    $this->actingAs($f->student)
        ->post('/waitlist', tuesdayTenToEleven($f->room))
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    $this->assertDatabaseHas('waitlist_entries', ['user_id' => $f->student->id, 'facility_id' => $f->room->id]);
});

it('gives a cancelled slot to the first in line and tells them by email and in realtime', function () {
    $f = faculty();
    $booking = bookedSlot($f);
    $first = User::factory()->create(['tenant_id' => $f->tenant->id]);

    $this->actingAs($first)->post('/waitlist', tuesdayTenToEleven($f->room))->assertSessionHasNoErrors();
    $this->actingAs($f->student)->post('/waitlist', tuesdayTenToEleven($f->room))->assertSessionHasNoErrors();

    Mail::fake();
    RecordingBroadcaster::$broadcasts = [];

    $this->actingAs($f->staff)->post("/bookings/{$booking->uuid}/cancel")->assertRedirect();

    expect(slotHolders($f->room)->pluck('user_id')->all())->toBe([$first->id])
        ->and(mailTo($first->email))->not->toBeEmpty()
        ->and(broadcastsOn("private-users.{$first->uuid}"))->not->toBeEmpty();

    $this->assertDatabaseMissing('waitlist_entries', ['user_id' => $first->id]);
    $this->assertDatabaseHas('waitlist_entries', ['user_id' => $f->student->id]);
});

it('keeps waitlists inside their own faculty', function () {
    $f = faculty();
    $other = faculty('Faculty of Engineering');
    bookedSlot($f);

    $this->actingAs($f->student)->post('/waitlist', tuesdayTenToEleven($f->room))->assertSessionHasNoErrors()->assertRedirect();
    $this->actingAs($other->staff)->post('/waitlist', tuesdayTenToEleven($f->room))->assertNotFound();

    expect(DB::table('waitlist_entries')->count())->toBe(1);
});

it('never gives the slot out twice when cancellations race', function () {
    $f = faculty();
    $booking = bookedSlot($f);
    $first = User::factory()->create(['tenant_id' => $f->tenant->id]);

    $this->actingAs($first)->post('/waitlist', tuesdayTenToEleven($f->room));
    $this->actingAs($f->student)->post('/waitlist', tuesdayTenToEleven($f->room));

    $cancel = fn () => $this->actingAs($f->staff)->post("/bookings/{$booking->uuid}/cancel")->status();

    concurrently($cancel, $cancel);

    expect(slotHolders($f->room)->pluck('user_id')->all())->toBe([$first->id]);
    $this->assertDatabaseHas('waitlist_entries', ['user_id' => $f->student->id]);
});
