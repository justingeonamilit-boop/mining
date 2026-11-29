<?php

use App\Models\Organization;

test('csrf token endpoint returns a fresh token for the current session', function () {
    $response = $this->getJson(route('csrf.token'));

    $response
        ->assertOk()
        ->assertJsonStructure(['token']);

    expect($response->json('token'))->toBeString()->not->toBe('');
});

test('opening dashboard pages does not invalidate the current csrf token', function () {
    Organization::factory()->create([
        'slug' => 'julz-gold-ore-mining',
        'status' => 'active',
    ]);

    $this->get('/super-admin/dashboard')->assertOk();

    $firstToken = session()->token();

    $this->get('/organizations/julz-gold-ore-mining/admin')->assertOk();

    expect(session()->token())->toBe($firstToken);
});
