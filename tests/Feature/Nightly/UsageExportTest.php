<?php

use App\Models\Booking;

// Each test makes its own data, so they pass in any order and in parallel.
function exportWithThreeBookings(): string
{
    $f = faculty();
    Booking::factory()->count(3)->sequence(
        ['starts_at' => '2026-03-10 09:00', 'ends_at' => '2026-03-10 10:00'],
        ['starts_at' => '2026-03-10 10:00', 'ends_at' => '2026-03-10 11:00'],
        ['starts_at' => '2026-03-10 11:00', 'ends_at' => '2026-03-10 12:00'],
    )->create(['facility_id' => $f->room->id, 'user_id' => $f->staff->id]);

    return body(test()->actingAs($f->admin)->get('/admin/reports/usage.csv')->assertOk());
}

it('exports usage as csv', function () {
    expect(exportWithThreeBookings())->toContain('Facility');
})->group('nightly');

it('writes one line per booking in the export', function () {
    $lines = array_filter(explode("\n", trim(exportWithThreeBookings())));

    expect($lines)->toHaveCount(4);
})->group('nightly');
