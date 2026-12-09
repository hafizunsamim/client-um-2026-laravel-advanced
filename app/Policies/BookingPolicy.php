<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\User;

class BookingPolicy
{
    public function decide(User $user, Booking $booking): bool
    {
        return $user->isAdmin() && $user->tenant_id === $booking->tenant_id;
    }
}
