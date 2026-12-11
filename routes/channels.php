<?php

use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (string) $user->id === (string) $id;
});

Broadcast::channel('tenant.{uuid}', fn (User $user, string $uuid) => $user->tenant->uuid === $uuid);
Broadcast::channel('users.{uuid}', fn (User $user, string $uuid) => $user->uuid === $uuid);
