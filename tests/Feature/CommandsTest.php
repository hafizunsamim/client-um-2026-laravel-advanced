<?php

use App\Models\Booking;
use Illuminate\Support\Facades\Mail;

beforeEach(fn () => $this->travelTo('2026-03-09 08:00'));

it('imports bookings from a csv', function () {
    fakeCalendar();
    $f = faculty();
    $file = tempnam(sys_get_temp_dir(), 'import');
    file_put_contents($file, "facility,email,starts_at,ends_at,purpose,attendees\n{$f->room->uuid},{$f->staff->email},2026-03-10 10:00,2026-03-10 11:00,Seminar,12\n");

    $this->artisan('bookings:import', ['file' => $file])->assertSuccessful();

    expect(Booking::sole())->purpose->toBe('Seminar')->user_id->toBe($f->staff->id);
});

it('reminds people about tomorrow\'s bookings', function () {
    $f = faculty();
    Booking::factory()->at('2026-03-09 14:00', '2026-03-09 15:00')->create(['facility_id' => $f->room->id, 'user_id' => $f->staff->id]);
    Mail::fake();

    $this->artisan('bookings:send-reminders')->assertSuccessful();

    expect(mailTo($f->staff->email))->toHaveCount(1);
});

it('sends the usage report to each faculty admin', function () {
    $f = faculty();
    Booking::factory()->at('2026-03-06 10:00', '2026-03-06 11:00')->create(['facility_id' => $f->room->id, 'user_id' => $f->staff->id]);
    Mail::fake();

    $this->artisan('reports:usage', ['--date' => '2026-03-06'])->assertSuccessful();

    expect(mailTo($f->admin->email))->toHaveCount(1);
});
