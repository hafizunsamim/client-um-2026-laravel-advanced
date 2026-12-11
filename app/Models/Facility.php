<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\HasUuid;
use Carbon\CarbonInterface;
use Database\Factories\FacilityFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $uuid
 * @property int $tenant_id
 * @property int $building_id
 * @property string $name
 * @property string $type
 * @property int $capacity
 * @property string $opens_at
 * @property string $closes_at
 * @property-read Building $building
 */
class Facility extends Model
{
    /** @use HasFactory<FacilityFactory> */
    use BelongsToTenant, HasFactory, HasUuid;

    public const TYPES = ['room', 'lab', 'hall', 'court'];

    protected $fillable = ['tenant_id', 'building_id', 'name', 'type', 'capacity', 'opens_at', 'closes_at'];

    /** @return BelongsTo<Tenant, $this> */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /** @return BelongsTo<Building, $this> */
    public function building(): BelongsTo
    {
        return $this->belongsTo(Building::class);
    }

    /** @return HasMany<Booking, $this> */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /**
     * Facilities are open Monday to Friday, between opens_at and closes_at.
     */
    public function isOpenBetween(CarbonInterface $start, CarbonInterface $end): bool
    {
        if ($start->isWeekend() || ! $start->isSameDay($end)) {
            return false;
        }

        return $start->format('H:i:s') >= $this->opens_at
            && $end->format('H:i:s') <= $this->closes_at;
    }

    /**
     * The public holiday on that day, if any. Holidays are national: the same for every faculty.
     */
    public function holidayOn(CarbonInterface $day): ?PublicHoliday
    {
        return PublicHoliday::where('date', $day->toDateString())->first();
    }

    public function hours(): string
    {
        return substr($this->opens_at, 0, 5).'–'.substr($this->closes_at, 0, 5);
    }
}
