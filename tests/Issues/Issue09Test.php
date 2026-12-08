<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo('2026-03-10 06:00');
    config(['queue.default' => 'database']);
});

it('sends every admin the report exactly once when the mail server fails for a moment', function () {
    $f = faculty();
    $second = User::factory()->admin()->create(['tenant_id' => $f->tenant->id]);
    $third = User::factory()->admin()->create(['tenant_id' => $f->tenant->id]);
    $delivered = unreliableMailServer([$second->email => 1]);

    $this->artisan('reports:usage')->assertSuccessful();
    workQueues();

    $to = collect($delivered)->pluck('to');

    foreach ([$f->admin, $second, $third] as $admin) {
        expect($to->filter(fn ($email) => $email === $admin->email))->toHaveCount(1);
    }
});

it('still sends the other reports when one address never works', function () {
    $f = faculty();
    $second = User::factory()->admin()->create(['tenant_id' => $f->tenant->id]);
    $delivered = unreliableMailServer([$f->admin->email => 1000]);

    $this->artisan('reports:usage')->assertSuccessful();
    workQueues();

    expect(collect($delivered)->pluck('to')->filter(fn ($email) => $email === $second->email))->toHaveCount(1);
});

it('tells operations once, at the end, how many reports were sent and how many failed', function () {
    $computing = faculty('Faculty of Computing');
    $engineering = faculty('Faculty of Engineering');
    User::factory()->admin()->create(['tenant_id' => $engineering->tenant->id]);
    $delivered = unreliableMailServer([$computing->admin->email => 1000]);

    $this->artisan('reports:usage')->assertSuccessful();
    workQueues();

    $summaries = collect($delivered)->where('to', config('services.operations.email'))->values();

    expect($summaries)->toHaveCount(1)
        ->and(strip_tags($summaries[0]['body']))->toContain('2 sent')->toContain('1 failed')
        ->and(collect($delivered)->last()['to'])->toBe(config('services.operations.email'));
});
