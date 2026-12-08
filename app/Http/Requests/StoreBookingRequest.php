<?php

namespace App\Http\Requests;

use App\Models\Facility;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Checks the shape of the form only. Opening hours, capacity and clashes are checked in CreateBooking.
 */
class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'facility' => ['required', 'string', 'exists:facilities,uuid'],
            'starts_at' => ['required', 'date', 'after:now'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'purpose' => ['required', 'string', 'max:255'],
            'attendees' => ['required', 'integer', 'min:1'],
        ];
    }

    public function facility(): Facility
    {
        return Facility::where('uuid', $this->input('facility'))->firstOrFail();
    }
}
