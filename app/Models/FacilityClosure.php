<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\HasUuid;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * A stretch of time a facility cannot be booked, e.g. for repairs.
 *
 * @property int $id
 * @property string $uuid
 * @property int $tenant_id
 * @property int $facility_id
 * @property int $closed_by
 * @property CarbonImmutable $starts_at
 * @property CarbonImmutable $ends_at
 * @property string $reason
 */
class FacilityClosure extends Model
{
    use BelongsToTenant, HasUuid;

    protected $fillable = ['tenant_id', 'facility_id', 'closed_by', 'starts_at', 'ends_at', 'reason'];

    protected function casts(): array
    {
        return [
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
        ];
    }

    /**
     * @param  Builder<FacilityClosure>  $query
     * @return Builder<FacilityClosure>
     */
    public function scopeOverlapping(Builder $query, int $facilityId, string $startsAt, string $endsAt): Builder
    {
        return $query->where('facility_id', $facilityId)
            ->where('starts_at', '<', $endsAt)
            ->where('ends_at', '>', $startsAt);
    }
}
