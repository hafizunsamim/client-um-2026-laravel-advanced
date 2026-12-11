<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Malaysia's national public holidays, typed in from the federal list: no paid API, no package.
 *
 * Only the main days kept across the country (Deepavali: all but Sarawak). State holidays and replacement
 * days are left out, because they depend on each state's weekend. The 2027 dates of the Islamic holidays
 * follow the moon: check them against the gazette when it is published.
 */
class PublicHolidaySeeder extends Seeder
{
    private const HOLIDAYS = [
        '2026-02-17' => 'Chinese New Year',
        '2026-02-18' => 'Chinese New Year (second day)',
        '2026-03-21' => 'Hari Raya Aidilfitri',
        '2026-03-22' => 'Hari Raya Aidilfitri (second day)',
        '2026-05-01' => 'Labour Day',
        '2026-05-27' => 'Hari Raya Haji',
        '2026-05-31' => 'Wesak Day',
        '2026-06-01' => 'Birthday of the Yang di-Pertuan Agong',
        '2026-06-17' => 'Awal Muharram',
        '2026-08-25' => 'Maulidur Rasul',
        '2026-08-31' => 'National Day',
        '2026-09-16' => 'Malaysia Day',
        '2026-11-08' => 'Deepavali',
        '2026-12-25' => 'Christmas Day',
        '2027-02-06' => 'Chinese New Year',
        '2027-02-07' => 'Chinese New Year (second day)',
        '2027-03-10' => 'Hari Raya Aidilfitri',
        '2027-03-11' => 'Hari Raya Aidilfitri (second day)',
        '2027-05-01' => 'Labour Day',
        '2027-05-17' => 'Hari Raya Haji',
        '2027-05-20' => 'Wesak Day',
        '2027-06-06' => 'Awal Muharram',
        '2027-06-07' => 'Birthday of the Yang di-Pertuan Agong',
        '2027-08-15' => 'Maulidur Rasul',
        '2027-08-31' => 'National Day',
        '2027-09-16' => 'Malaysia Day',
        '2027-10-29' => 'Deepavali',
        '2027-12-25' => 'Christmas Day',
    ];

    public function run(): void
    {
        $rows = collect(self::HOLIDAYS)->map(fn (string $name, string $date) => ['date' => $date, 'name' => $name])->values()->all();

        // Safe to run again: a date already there only gets its name updated.
        DB::table('public_holidays')->upsert($rows, ['date'], ['name']);
    }
}
