<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A national public holiday. The same for every faculty, so it is not tenant-scoped.
 *
 * @property int $id
 * @property string $date
 * @property string $name
 */
class PublicHoliday extends Model
{
    public $timestamps = false;

    protected $fillable = ['date', 'name'];
}
