<?php

namespace App\Support;

use App\Models\Tenant;
use Illuminate\Support\Facades\Auth;

/**
 * The faculty the signed-in user belongs to. Shared with every view as $faculty.
 */
class CurrentFaculty
{
    // No memo: this object outlives a request under Octane, the tenant must not.
    public function get(): ?Tenant
    {
        return Tenant::current() ?? Auth::user()?->tenant;
    }

    public function id(): ?int
    {
        return $this->get()?->id;
    }

    public function name(): string
    {
        return $this->get()->name ?? config('app.name');
    }
}
