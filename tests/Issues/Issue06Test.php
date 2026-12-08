<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// The test client reuses one application for every request in a test, as Octane does.

it('shows each faculty its own name and rooms on consecutive web requests', function () {
    $computing = faculty('Faculty of Computing');
    $engineering = faculty('Faculty of Engineering');

    $this->actingAs($computing->staff)
        ->get('/facilities')
        ->assertOk()
        ->assertSee('Faculty of Computing')
        ->assertSee($computing->room->name);

    $this->actingAs($engineering->staff)
        ->get('/facilities')
        ->assertOk()
        ->assertSee('Faculty of Engineering')
        ->assertSee($engineering->room->name)
        ->assertDontSee('Faculty of Computing')
        ->assertDontSee($computing->room->name);
});

it('gives each faculty its own facilities on consecutive api requests', function () {
    $computing = faculty('Faculty of Computing');
    $engineering = faculty('Faculty of Engineering');

    $this->actingAs($computing->staff, 'sanctum')
        ->getJson('/api/v1/facilities')
        ->assertOk()
        ->assertJsonPath('faculty', 'Faculty of Computing')
        ->assertJsonFragment(['uuid' => $computing->room->uuid]);

    $this->actingAs($engineering->staff, 'sanctum')
        ->getJson('/api/v1/facilities')
        ->assertOk()
        ->assertJsonPath('faculty', 'Faculty of Engineering')
        ->assertJsonFragment(['uuid' => $engineering->room->uuid])
        ->assertJsonMissing(['uuid' => $computing->room->uuid]);
});
