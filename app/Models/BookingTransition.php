<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One line of a booking's history. Rows are added, never changed.
 *
 * @property string $from
 * @property string $to
 * @property string|null $reason
 * @property CarbonImmutable $created_at
 * @property-read User $user
 */
class BookingTransition extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['tenant_id', 'booking_id', 'user_id', 'from', 'to', 'reason'];

    protected function casts(): array
    {
        return ['created_at' => 'immutable_datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
