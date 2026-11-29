<?php

use App\Models\User;
use App\Models\Worker;

test('react native client can login with employee id and receive a bearer token', function () {
    $user = User::factory()->create([
        'employee_id' => 'EMP100',
        'role' => 'user',
    ]);
    Worker::factory()->create([
        'employee_id' => 'EMP100',
        'name' => 'Test Employee',
        'department' => 'Mining',
        'location' => 'Pit A',
    ]);

    $response = $this->postJson('/api/auth/login', [
        'employee_id' => ' emp100 ',
        'password' => 'password',
        'device_name' => 'Expo Go',
    ]);

    $response
        ->assertOk()
        ->assertJsonPath('token_type', 'Bearer')
        ->assertJsonPath('user.id', $user->id)
        ->assertJsonPath('user.employee_id', 'EMP100')
        ->assertJsonPath('user.role', 'user')
        ->assertJsonPath('worker.employee_id', 'EMP100')
        ->assertJsonPath('worker.department', 'Mining')
        ->assertJsonStructure([
            'token',
            'token_type',
            'user' => ['id', 'name', 'email', 'employee_id', 'role'],
            'worker',
        ]);

    expect($response->json('token'))->toBeString()->not->toBeEmpty();
});

test('react native login rejects invalid credentials', function () {
    User::factory()->create([
        'employee_id' => 'EMP200',
    ]);

    $this->postJson('/api/auth/login', [
        'employee_id' => 'EMP200',
        'password' => 'wrong-password',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('employee_id');
});

test('react native client can fetch current user and revoke current token', function () {
    $user = User::factory()->create([
        'employee_id' => 'EMP300',
        'role' => 'admin',
    ]);

    $token = $user->createToken('test-device')->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/auth/user')
        ->assertOk()
        ->assertJsonPath('user.employee_id', 'EMP300')
        ->assertJsonPath('user.role', 'admin');

    $this->withToken($token)
        ->postJson('/api/auth/logout')
        ->assertOk()
        ->assertJsonPath('message', 'Logged out successfully.');

    $this->app['auth']->forgetGuards();

    $this->withToken($token)
        ->getJson('/api/auth/user')
        ->assertUnauthorized();
});
