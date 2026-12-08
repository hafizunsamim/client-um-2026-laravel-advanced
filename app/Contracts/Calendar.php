<?php

namespace App\Contracts;

use App\Models\Booking;

interface Calendar
{
    public function push(Booking $booking): void;
}
