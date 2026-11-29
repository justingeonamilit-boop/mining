<?php

use App\Models\Organization;
use App\Models\User;
use App\Models\Worker;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->actingAs(User::factory()->create(['role' => 'admin']));
});

test('workers can be created listed shown updated and deleted through the admin api', function () {
    $createResponse = $this->postJson('/api/admin/workers', [
        'name' => 'Jhedelson Mosa',
        'department' => 'Ore Processing',
        'location' => 'Processing Plant',
    ]);

    $employeeId = $createResponse->json('data.employee_id');

    $createResponse
        ->assertCreated()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.name', 'Jhedelson Mosa');

    expect($employeeId)->toStartWith('EMP');

    $workerId = $createResponse->json('data.id');

    $this->assertDatabaseHas('workers', [
        'employee_id' => $employeeId,
        'name' => 'Jhedelson Mosa',
        'status' => 'active',
        'base_salary' => 25000,
        'deductions' => 1500,
    ]);

    $createdUser = User::query()->where('employee_id', $employeeId)->first();

    expect($createdUser)->not->toBeNull();
    expect($createdUser->name)->toBe('Jhedelson Mosa');
    expect($createdUser->email)->toBe('jhedelson.mosa@example.com');
    expect(Hash::check('Mosa', $createdUser->password))->toBeTrue();

    $this->getJson('/api/admin/workers')
        ->assertOk()
        ->assertJsonFragment([
            'employee_id' => $employeeId,
            'name' => 'Jhedelson Mosa',
        ]);

    $this->getJson("/api/admin/workers/{$workerId}")
        ->assertOk()
        ->assertJsonFragment([
            'employee_id' => $employeeId,
            'name' => 'Jhedelson Mosa',
        ])
        ->assertJsonPath('profile.employment.department', 'Ore Processing')
        ->assertJsonPath('profile.employment.location', 'Processing Plant')
        ->assertJsonPath('profile.account.email', 'jhedelson.mosa@example.com')
        ->assertJsonPath('profile.compensation.net_salary', 23500);

    $updateResponse = $this->putJson("/api/admin/workers/{$workerId}", [
        'name' => 'Jhedelson Cruz Mosa',
        'department' => 'Equipment Maintenance',
        'location' => 'Main Office',
    ]);

    $updateResponse
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.name', 'Jhedelson Cruz Mosa')
        ->assertJsonPath('data.status', 'active');

    $this->assertDatabaseHas('workers', [
        'employee_id' => $employeeId,
        'name' => 'Jhedelson Cruz Mosa',
        'department' => 'Equipment Maintenance',
        'location' => 'Main Office',
        'status' => 'active',
    ]);

    $updatedUser = User::query()->where('employee_id', $employeeId)->first();

    expect($updatedUser)->not->toBeNull();
    expect($updatedUser->name)->toBe('Jhedelson Cruz Mosa');
    expect($updatedUser->email)->toBe('jhedelson.cruz.mosa@example.com');
    expect(Hash::check('Mosa', $updatedUser->password))->toBeTrue();

    $this->deleteJson("/api/admin/workers/{$workerId}")
        ->assertNoContent();

    $this->assertDatabaseMissing('workers', [
        'employee_id' => $employeeId,
    ]);

    $this->assertDatabaseMissing('users', [
        'employee_id' => $employeeId,
    ]);
});

test('worker creation validates required fields', function () {
    $response = $this->postJson('/api/admin/workers', []);

    $response
        ->assertUnprocessable()
        ->assertJsonValidationErrors([
            'name',
            'department',
            'location',
        ]);
});

test('worker profile picture response includes a temporary storage url', function () {
    Storage::fake('public');
    $worker = Worker::factory()->create();

    $response = $this->postJson("/api/admin/workers/{$worker->id}/profile-picture", [
        'profile_picture' => UploadedFile::fake()->image('profile.png'),
    ]);

    $response
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('profile_picture', $worker->fresh()->profile_picture);

    expect($response->json('profile_picture_url'))
        ->toBeString()
        ->toContain($worker->fresh()->profile_picture);
    expect($worker->fresh()->profile_picture_url)->toBeString();
});

test('worker creation assigns the next employee id automatically', function () {
    Worker::factory()->create(['employee_id' => 'EMP009']);
    Worker::factory()->create(['employee_id' => 'EMP010']);

    $response = $this->postJson('/api/admin/workers', [
        'name' => 'Maria Santos',
        'department' => 'Mining Operations',
        'location' => 'Pit B',
    ]);

    $response
        ->assertCreated()
        ->assertJsonPath('data.employee_id', 'EMP011');

    $this->assertDatabaseHas('workers', [
        'employee_id' => 'EMP011',
        'name' => 'Maria Santos',
    ]);
});

test('organization admins create workers with isolated organization employee ids', function () {
    $organization = Organization::factory()->create([
        'slug' => 'chris-gold-ore-mining',
    ]);
    $admin = User::factory()->create([
        'organization_id' => $organization->id,
        'role' => 'admin',
    ]);

    Worker::factory()->create([
        'organization_id' => $organization->id,
        'employee_id' => 'CHRIS-EMP009',
    ]);
    Worker::factory()->create([
        'employee_id' => 'EMP999',
    ]);

    $response = $this->actingAs($admin)->postJson('/api/admin/workers', [
        'name' => 'Chris Tenant Worker',
        'department' => 'Mining Operations',
        'location' => 'Pit A',
    ]);

    $response
        ->assertCreated()
        ->assertJsonPath('data.employee_id', 'CHRIS-EMP010');

    $this->assertDatabaseHas('workers', [
        'organization_id' => $organization->id,
        'employee_id' => 'CHRIS-EMP010',
        'name' => 'Chris Tenant Worker',
    ]);
    $this->assertDatabaseHas('users', [
        'organization_id' => $organization->id,
        'employee_id' => 'CHRIS-EMP010',
        'role' => 'user',
    ]);
});

test('worker updates can be partial', function () {
    $worker = Worker::factory()->create([
        'employee_id' => 'EMP777',
        'name' => 'Pedro Dela Cruz',
        'department' => 'Mining Operations',
        'location' => 'Pit A',
        'status' => 'active',
        'base_salary' => 24000,
        'deductions' => 1200,
    ]);

    User::factory()->create([
        'employee_id' => 'EMP777',
        'name' => 'Pedro Dela Cruz',
        'email' => 'pedro.dela.cruz@example.com',
        'role' => 'user',
    ]);

    $response = $this->putJson("/api/admin/workers/{$worker->id}", [
        'location' => 'Pit B',
    ]);

    $response
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.location', 'Pit B');

    $this->assertDatabaseHas('workers', [
        'employee_id' => 'EMP777',
        'location' => 'Pit B',
    ]);
});
