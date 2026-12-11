<?php

namespace App\Http\Requests;

use App\Data\BookingData;
use App\Models\Facility;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Checks the shape of the series only. Opening hours, capacity, clashes and holidays are checked per week.
 */
class StoreBookingSeriesRequest extends FormRequest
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
            // 1 is Monday, 5 is Friday: facilities are closed at weekends.
            'weekday' => ['required', 'integer', 'between:1,5'],
            'starts' => ['required', 'date_format:H:i'],
            'ends' => ['required', 'date_format:H:i', 'after:starts'],
            'from' => ['required', 'date', 'after:today'],
            'until' => ['required', 'date', 'after_or_equal:from'],
            'purpose' => ['required', 'string', 'max:255'],
            'attendees' => ['required', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [function (Validator $validator) {
            // A semester is 14 weeks; a longer series is almost always a typo in the year.
            if ($validator->errors()->isEmpty() && $this->firstWeek()->startsAt->addWeeks(14)->lte($this->until())) {
                $validator->errors()->add('until', 'A series runs for 14 weeks at most.');
            }
        }];
    }

    public function facility(): Facility
    {
        return Facility::where('uuid', $this->input('facility'))->firstOrFail();
    }

    /**
     * The first chosen weekday on or after "from".
     */
    public function firstWeek(): BookingData
    {
        $day = CarbonImmutable::parse($this->input('from'))->subDay()->next($this->integer('weekday') % 7);

        return new BookingData(
            $day->setTimeFromTimeString($this->input('starts')),
            $day->setTimeFromTimeString($this->input('ends')),
            $this->input('purpose'),
            $this->integer('attendees'),
        );
    }

    public function until(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->input('until'));
    }
}
