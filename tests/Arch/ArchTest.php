<?php

// Architecture rules: they read the code, not run it, so they guard the shape of the app.

arch('no debug calls left behind')
    ->preset()->php();

arch('no unsafe functions')
    ->preset()->security()
    ->ignoring([
        'Database\Seeders',                          // demo data may use mt_rand
        'App\Http\Middleware\EnsureIdempotency',   // sha1 only shortens a cache key
    ]);

arch('env() is read only in config, so config:cache keeps working')
    ->expect('env')
    ->not->toBeUsedIn('App');

arch('controllers end in Controller')
    ->expect('App\Http\Controllers')
    ->toHaveSuffix('Controller');

arch('actions do one thing, in handle()')
    ->expect('App\Actions')
    ->toHaveMethod('handle');

arch('models are Eloquent models')
    ->expect('App\Models')
    ->classes()
    ->toExtend('Illuminate\Database\Eloquent\Model');

arch('jobs go to the queue')
    ->expect('App\Jobs')
    ->toImplement('Illuminate\Contracts\Queue\ShouldQueue');

arch('mail is a Mailable')
    ->expect('App\Mail')
    ->toExtend('Illuminate\Mail\Mailable');

arch('contracts are interfaces')
    ->expect('App\Contracts')
    ->toBeInterfaces();

arch('enums are enums')
    ->expect('App\Enums')
    ->toBeEnums();
