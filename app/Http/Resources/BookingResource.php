<?php

namespace App\Http\Resources;

use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * What the API shows of a booking. A new column stays private until it is added here.
 *
 * @mixin Booking
 */
class BookingResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'facility' => [
                'uuid' => $this->facility->uuid,
                'name' => $this->facility->name,
            ],
            'starts_at' => $this->starts_at->toIso8601String(),
            'ends_at' => $this->ends_at->toIso8601String(),
            'purpose' => $this->purpose,
            'attendees' => $this->attendees,
            'status' => $this->status,
            'booked_by' => $this->user->name,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
