<?php

use App\Models\AttendanceLog;
use App\Models\User;
use App\Models\Worker;
use Carbon\Carbon;

beforeEach(function () {
    $this->actingAs(User::factory()->create(['role' => 'user']));
});

test('today attendance endpoint returns the latest session for each employee', function () {
    Carbon::setTestNow('2026-04-11 08:00:00');

    $firstWorker = Worker::factory()->create([
        'employee_id' => 'EMP002',
        'name' => 'Jhedelson Mosa',
        'department' => 'Ore Processing',
        'location' => 'Processing Plant',
    ]);

    $secondWorker = Worker::factory()->create([
        'employee_id' => 'EMP003',
        'name' => 'Sanger Santillana',
        'department' => 'Equipment Maintenance',
        'location' => 'Main Office',
    ]);

    AttendanceLog::query()->create([
        'employee_id' => 'EMP002',
        'worker_id' => $firstWorker->id,
        'name' => 'Jhedelson Mosa',
        'department' => 'Ore Processing',
        'location' => 'Processing Plant',
        'status' => 'checked-in',
        'checked_in_at' => now()->copy()->subHours(2),
        'checked_out_at' => null,
        'duration_minutes' => null,
    ]);

    AttendanceLog::query()->create([
        'employee_id' => 'EMP002',
        'worker_id' => $firstWorker->id,
        'name' => 'Jhedelson Mosa',
        'department' => 'Ore Processing',
        'location' => 'Processing Plant',
        'status' => 'checked-out',
        'checked_in_at' => now()->copy()->subHour(),
        'checked_out_at' => now()->copy()->subMinutes(15),
        'duration_minutes' => 45,
    ]);

    AttendanceLog::query()->create([
        'employee_id' => 'EMP003',
        'worker_id' => $secondWorker->id,
        'name' => 'Sanger Santillana',
        'department' => 'Equipment Maintenance',
        'location' => 'Main Office',
        'status' => 'checked-in',
        'checked_in_at' => now()->copy()->subMinutes(30),
        'checked_out_at' => null,
        'duration_minutes' => null,
    ]);

    $response = $this->getJson('/api/attendance/today');

    $response
        ->assertOk()
        ->assertJsonPath('data.0.employee_id', 'EMP002')
        ->assertJsonPath('data.0.status', 'checked-out')
        ->assertJsonPath('data.1.employee_id', 'EMP003')
        ->assertJsonPath('data.1.status', 'checked-in');

    Carbon::setTestNow();
});

test('employee dtr logs endpoint returns recent attendance logs', function () {
    Carbon::setTestNow('2026-04-11 09:30:00');

    $worker = Worker::factory()->create([
        'employee_id' => 'EMP002',
        'name' => 'Jhedelson Mosa',
        'department' => 'Ore Processing',
        'location' => 'Processing Plant',
    ]);

    AttendanceLog::query()->create([
        'employee_id' => 'EMP002',
        'worker_id' => $worker->id,
        'name' => 'Jhedelson Mosa',
        'department' => 'Ore Processing',
        'location' => 'Processing Plant',
        'status' => 'checked-out',
        'checked_in_at' => Carbon::parse('2026-04-09 23:00:00', 'UTC'),
        'checked_out_at' => Carbon::parse('2026-04-10 03:00:00', 'UTC'),
        'duration_minutes' => 240,
    ]);

    AttendanceLog::query()->create([
        'employee_id' => 'EMP002',
        'worker_id' => $worker->id,
        'name' => 'Jhedelson Mosa',
        'department' => 'Ore Processing',
        'location' => 'Processing Plant',
        'status' => 'checked-out',
        'checked_in_at' => Carbon::parse('2026-04-10 23:00:00', 'UTC'),
        'checked_out_at' => Carbon::parse('2026-04-11 03:00:00', 'UTC'),
        'duration_minutes' => 240,
    ]);

    AttendanceLog::query()->create([
        'employee_id' => 'EMP002',
        'worker_id' => $worker->id,
        'name' => 'Jhedelson Mosa',
        'department' => 'Ore Processing',
        'location' => 'Processing Plant',
        'status' => 'checked-in',
        'checked_in_at' => Carbon::parse('2026-04-11 05:00:00', 'UTC'),
        'checked_out_at' => null,
        'duration_minutes' => null,
    ]);

    $response = $this->getJson('/api/attendance/logs/emp002');

    $response
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.date', '2026-04-11')
        ->assertJsonPath('data.0.employee_id', 'EMP002')
        ->assertJsonPath('data.0.status', 'checked-in')
        ->assertJsonPath('data.0.am_checked_in_at', Carbon::parse('2026-04-10 23:00:00', 'UTC')->toISOString())
        ->assertJsonPath('data.0.am_checked_out_at', Carbon::parse('2026-04-11 03:00:00', 'UTC')->toISOString())
        ->assertJsonPath('data.0.pm_checked_in_at', Carbon::parse('2026-04-11 05:00:00', 'UTC')->toISOString())
        ->assertJsonPath('data.0.pm_checked_out_at', null)
        ->assertJsonPath('data.0.duration_minutes', 240)
        ->assertJsonPath('data.1.date', '2026-04-10')
        ->assertJsonPath('data.1.duration_minutes', 240);

    $filteredResponse = $this->getJson('/api/attendance/logs/emp002?date=2026-04-10');

    $filteredResponse
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.status', 'checked-out')
        ->assertJsonPath('data.0.duration_minutes', 240);

    AttendanceLog::query()->create([
        'employee_id' => 'EMP002',
        'worker_id' => $worker->id,
        'name' => 'Jhedelson Mosa',
        'department' => 'Ore Processing',
        'location' => 'Processing Plant',
        'status' => 'checked-out',
        'checked_in_at' => Carbon::parse('2026-05-13 18:56:00', 'UTC'),
        'checked_out_at' => Carbon::parse('2026-05-13 19:04:00', 'UTC'),
        'duration_minutes' => 8,
    ]);

    $manilaDateResponse = $this->getJson('/api/attendance/logs/emp002?date=2026-05-14');

    $manilaDateResponse
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.duration_minutes', 8);

    Carbon::setTestNow();
});
