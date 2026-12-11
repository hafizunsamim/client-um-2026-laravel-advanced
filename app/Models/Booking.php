<?php

namespace App\Models;

use App\Events\BookingChanged;
use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\HasUuid;
use Carbon\CarbonImmutable;
use Database\Factories\BookingFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * @property int $id
 * @property string $uuid
 * @property int $tenant_id
 * @property int $facility_id
 * @property int $user_id
 * @property CarbonImmutable $starts_at
 * @property CarbonImmutable $ends_at
 * @property string $purpose
 * @property int $attendees
 * @property string $status
 * @property int|null $approved_by
 * @property-read Facility $facility
 * @property-read User $user
 * @property-read User|null $approver
 */
class Booking extends Model
{
    /** @use HasFactory<BookingFactory> */
    use BelongsToTenant, HasFactory, HasUuid;

    public const ACTIVE = ['pending', 'approved'];

    /** @var array<string, class-string> */
    protected $dispatchesEvents = [
        'created' => BookingChanged::class,
        'updated' => BookingChanged::class,
    ];

    protected static function booted(): void
    {
        // After the commit: a dashboard opened before it would put the old numbers back in the cache.
        $forget = fn (Booking $booking) => DB::afterCommit(fn () => Cache::forget(static::dashboardCacheKey($booking->tenant_id)));

        static::saved($forget);
        static::deleted($forget);
    }

    public static function dashboardCacheKey(int $tenantId): string
    {
        return "dashboard:{$tenantId}:".now()->startOfWeek()->toDateString();
    }

    protected $fillable = [
        'tenant_id', 'facility_id', 'user_id', 'starts_at', 'ends_at',
        'purpose', 'attendees', 'status', 'approved_by',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<Tenant, $this> */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /** @return BelongsTo<Facility, $this> */
    public function facility(): BelongsTo
    {
        return $this->belongsTo(Facility::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<User, $this> */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /** @return HasMany<BookingTransition, $this> */
    public function transitions(): HasMany
    {
        return $this->hasMany(BookingTransition::class)->orderBy('id');
    }

    /**
     * @param  Builder<Booking>  $query
     * @return Builder<Booking>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', self::ACTIVE);
    }

    /**
     * @param  Builder<Booking>  $query
     * @return Builder<Booking>
     */
    public function scopeOverlapping(Builder $query, int $facilityId, string $startsAt, string $endsAt): Builder
    {
        return $query->where('facility_id', $facilityId)
            ->whereIn('status', self::ACTIVE)
            ->where('starts_at', '<', $endsAt)
            ->where('ends_at', '>', $startsAt);
    }

    public function isActive(): bool
    {
        return in_array($this->status, self::ACTIVE, true);
    }
}
