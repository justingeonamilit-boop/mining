<?php

test('api v1 test endpoint returns the expected response', function () {
    $response = $this->getJson('/api/v1/test');

    $response
        ->assertOk()
        ->assertJson([
            'message' => 'API v1 test endpoint',
        ]);
});
