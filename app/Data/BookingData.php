<?php

namespace App\Data;

use Carbon\CarbonImmutable;

/**
 * What a booking needs, already in the right types, whoever sends it.
 */
final readonly class BookingData
{
    public function __construct(
        public CarbonImmutable $startsAt,
        public CarbonImmutable $endsAt,
        public string $purpose,
        public int $attendees,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): self
    {
        return new self(
            startsAt: CarbonImmutable::parse($data['starts_at']),
            endsAt: CarbonImmutable::parse($data['ends_at']),
            purpose: $data['purpose'],
            attendees: (int) $data['attendees'],
        );
    }
}
