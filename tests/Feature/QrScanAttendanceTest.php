<?php

use App\Models\AttendanceLog;
use App\Models\User;
use App\Models\Worker;
use Carbon\Carbon;

test('qr scan can be processed without a csrf token', function () {
    $this->withMiddleware();

    $user = User::factory()->create([
        'employee_id' => 'EMP900',
        'role' => 'user',
    ]);

    Worker::factory()->create([
        'employee_id' => 'EMP900',
        'name' => $user->name,
        'department' => 'Mining Operations',
        'location' => 'Pit A',
        'status' => 'active',
        'base_salary' => 25000,
        'deductions' => 1500,
    ]);

    $response = $this->postJson('/attendance/scan', [
        'employee_id' => 'EMP900',
    ]);

    $response
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.action', 'checked-in')
        ->assertJsonPath('data.session', 'logged_in');

    $this->assertAuthenticatedAs($user);
});

test('scan route redirects to the user dashboard with normalized employee id', function () {
    $response = $this->get('/scan/emp904');

    $response->assertRedirect('/organizations/julz-gold-ore-mining?employee_id=EMP904&action=scan');
});

test('qr scan logs in a user and checks in attendance', function () {
    $user = User::factory()->create([
        'employee_id' => 'EMP901',
        'role' => 'user',
    ]);

    Worker::factory()->create([
        'employee_id' => 'EMP901',
        'name' => $user->name,
        'department' => 'Mining Operations',
        'location' => 'Pit A',
        'status' => 'active',
        'base_salary' => 25000,
        'deductions' => 1500,
    ]);

    $response = $this->post('/attendance/scan', [
        'employee_id' => 'EMP901',
    ]);

    $response
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.action', 'checked-in')
        ->assertJsonPath('data.session', 'logged_in');

    $this->assertAuthenticatedAs($user);

    $this->assertDatabaseHas('attendance_logs', [
        'employee_id' => 'EMP901',
        'status' => 'checked-in',
    ]);
});

test('scanning again checks out and logs out the same user', function () {
    $user = User::factory()->create([
        'employee_id' => 'EMP902',
        'role' => 'user',
    ]);

    Worker::factory()->create([
        'employee_id' => 'EMP902',
        'name' => $user->name,
        'department' => 'Ore Processing',
        'location' => 'Processing Plant',
        'status' => 'active',
        'base_salary' => 23000,
        'deductions' => 1800,
    ]);

    $this->post('/attendance/scan', [
        'employee_id' => 'EMP902',
    ])->assertOk();

    $this->assertAuthenticatedAs($user);

    $response = $this->post('/attendance/scan', [
        'employee_id' => 'EMP902',
    ]);

    $response
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.action', 'checked-out')
        ->assertJsonPath('data.session', 'logged_out');

    $this->assertGuest();

    expect(
        AttendanceLog::query()
            ->where('employee_id', 'EMP902')
            ->latest('checked_in_at')
            ->value('status')
    )->toBe('checked-out');
});

test('qr scan auto-creates missing user account for existing worker', function () {
    Worker::factory()->create([
        'employee_id' => 'EMP903',
        'name' => 'Pedro Dela Cruz',
        'department' => 'Mining Operations',
        'location' => 'Pit B',
        'status' => 'active',
        'base_salary' => 24000,
        'deductions' => 1200,
    ]);

    $response = $this->post('/attendance/scan', [
        'employee_id' => 'EMP903',
    ]);

    $response
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.session', 'logged_in')
        ->assertJsonPath('data.action', 'checked-in');

    $createdUser = User::query()->where('employee_id', 'EMP903')->first();

    expect($createdUser)->not->toBeNull();
    expect($createdUser->role)->toBe('user');

    $this->assertAuthenticatedAs($createdUser);
});

test('qr scan reuses an existing admin account for the employee', function () {
    $admin = User::factory()->create([
        'employee_id' => 'EMP904',
        'role' => 'admin',
    ]);

    Worker::factory()->create([
        'employee_id' => 'EMP904',
        'name' => $admin->name,
        'department' => 'Safety and Compliance',
        'location' => 'Main Office',
        'status' => 'active',
        'base_salary' => 26000,
        'deductions' => 1400,
    ]);

    $response = $this->post('/attendance/scan', [
        'employee_id' => 'EMP904',
    ]);

    $response
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.session', 'logged_in')
        ->assertJsonPath('data.action', 'checked-in')
        ->assertJsonPath('data.user.employee_id', 'EMP904')
        ->assertJsonPath('data.user.role', 'admin');

    expect(User::query()->where('employee_id', 'EMP904')->count())->toBe(1);
    $this->assertAuthenticatedAs($admin);
});

test('today attendance exposes late arrival compliance issues during work hours', function () {
    Carbon::setTestNow(Carbon::parse('2026-05-12 08:00:00'));

    AttendanceLog::query()->create([
        'employee_id' => 'EMP905',
        'name' => 'Late Employee',
        'department' => 'Mining Operations',
        'location' => 'Pit A',
        'status' => 'checked-out',
        'checked_in_at' => Carbon::parse('2026-05-12 07:15:00'),
        'checked_out_at' => Carbon::parse('2026-05-12 11:00:00'),
        'duration_minutes' => 225,
    ]);

    AttendanceLog::query()->create([
        'employee_id' => 'EMP905',
        'name' => 'Late Employee',
        'department' => 'Mining Operations',
        'location' => 'Pit A',
        'status' => 'checked-in',
        'checked_in_at' => Carbon::parse('2026-05-12 13:00:00'),
        'checked_out_at' => null,
        'duration_minutes' => null,
    ]);

    $this->actingAs(User::factory()->create(['role' => 'user']));

    $response = $this->getJson('/api/attendance/today');

    $response
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.0.employee_id', 'EMP905')
        ->assertJsonPath('data.0.check_in_time', Carbon::parse('2026-05-12 13:00:00')->toISOString())
        ->assertJsonPath('data.0.compliance_issues.0.type', 'Late Arrival')
        ->assertJsonPath('data.0.compliance_issues.0.status', 'Warning');

    expect($response->json('data.0.compliance_issues.0.description'))->toContain('15 minutes late');
});
