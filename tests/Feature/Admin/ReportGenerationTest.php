<?php

use App\Models\AttendanceLog;
use App\Models\PayrollSetting;
use App\Models\User;
use App\Models\Worker;
use Carbon\Carbon;

beforeEach(function () {
    Carbon::setTestNow(Carbon::parse('2026-04-04 08:00:00'));
    $this->actingAs(User::factory()->create(['role' => 'admin']));
});

afterEach(function () {
    Carbon::setTestNow();
});

test('attendance reports can be generated for the selected time period', function () {
    $worker = Worker::factory()->create([
        'employee_id' => 'EMP100',
        'name' => 'Juan Dela Cruz',
        'department' => 'Mining Operations',
        'location' => 'Pit A',
    ]);

    AttendanceLog::query()->create([
        'employee_id' => $worker->employee_id,
        'worker_id' => $worker->id,
        'name' => $worker->name,
        'department' => $worker->department,
        'location' => $worker->location,
        'status' => 'checked-out',
        'checked_in_at' => Carbon::parse('2026-04-02 08:00:00'),
        'checked_out_at' => Carbon::parse('2026-04-02 17:00:00'),
        'duration_minutes' => 540,
    ]);

    $response = $this->getJson('/api/reports?type=attendance&period=weekly');

    $response
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.type', 'attendance')
        ->assertJsonPath('data.period', 'weekly')
        ->assertJsonPath('data.title', 'Attendance Report')
        ->assertJsonPath('data.rows.0.employee_id', 'EMP100')
        ->assertJsonPath('data.rows.0.present_days', 1);
});

test('payroll reports can be generated for the selected time period', function () {
    Worker::factory()->create([
        'employee_id' => 'EMP200',
        'name' => 'Maria Santos',
        'department' => 'Ore Processing',
        'location' => 'Processing Plant',
        'base_salary' => 24000,
        'deductions' => 1200,
    ]);

    PayrollSetting::query()->create([
        'payday' => 15,
        'tax_rate' => 10,
        'sss_rate' => 1,
        'philhealth_rate' => 1,
        'pagibig_rate' => 1,
        'overtime_rate' => 1.25,
        'working_hours_per_day' => 8,
        'working_days_per_week' => 5,
    ]);

    $response = $this->getJson('/api/reports?type=payroll&period=monthly');

    $response
        ->assertOk()
        ->assertJsonPath('data.type', 'payroll')
        ->assertJsonPath('data.title', 'Payroll Report')
        ->assertJsonPath('data.rows.0.employee_id', 'EMP200')
        ->assertJsonPath('data.rows.0.net_pay', 19680);
});

test('compliance reports can be generated for the selected time period', function () {
    $worker = Worker::factory()->create([
        'employee_id' => 'EMP300',
        'name' => 'Pedro Ramos',
        'department' => 'Safety and Compliance',
        'location' => 'Main Office',
    ]);

    AttendanceLog::query()->create([
        'employee_id' => $worker->employee_id,
        'worker_id' => $worker->id,
        'name' => $worker->name,
        'department' => $worker->department,
        'location' => $worker->location,
        'status' => 'checked-in',
        'checked_in_at' => Carbon::parse('2026-04-04 07:15:00'),
        'checked_out_at' => null,
        'duration_minutes' => null,
    ]);

    $response = $this->getJson('/api/reports?type=compliance&period=daily');

    $response
        ->assertOk()
        ->assertJsonPath('data.type', 'compliance')
        ->assertJsonPath('data.title', 'Compliance Report')
        ->assertJsonPath('data.rows.0.employee_id', 'EMP300')
        ->assertJsonPath('data.rows.0.type', 'Late Arrival')
        ->assertJsonPath('data.rows.0.status', 'Warning');

    expect($response->json('data.rows.0.description'))->toContain('15 minutes late');
});

test('summary reports can be generated for the selected time period', function () {
    $worker = Worker::factory()->create([
        'employee_id' => 'EMP400',
        'name' => 'Liza Domingo',
        'department' => 'Equipment Maintenance',
        'location' => 'Pit C',
        'base_salary' => 22000,
        'deductions' => 1000,
    ]);

    AttendanceLog::query()->create([
        'employee_id' => $worker->employee_id,
        'worker_id' => $worker->id,
        'name' => $worker->name,
        'department' => $worker->department,
        'location' => $worker->location,
        'status' => 'checked-out',
        'checked_in_at' => Carbon::parse('2026-04-03 08:00:00'),
        'checked_out_at' => Carbon::parse('2026-04-03 16:00:00'),
        'duration_minutes' => 480,
    ]);

    $response = $this->getJson('/api/reports?type=summary&period=weekly');

    $response
        ->assertOk()
        ->assertJsonPath('data.type', 'summary')
        ->assertJsonPath('data.title', 'Summary Report')
        ->assertJsonPath('data.rows.0.department', 'Equipment Maintenance')
        ->assertJsonPath('data.rows.0.worker_count', 1);
});

test('reports can be exported as csv for the selected filters', function () {
    $worker = Worker::factory()->create([
        'employee_id' => 'EMP500',
        'name' => 'Ana Reyes',
        'department' => 'Ore Processing',
        'location' => 'Processing Plant',
    ]);

    AttendanceLog::query()->create([
        'employee_id' => $worker->employee_id,
        'worker_id' => $worker->id,
        'name' => $worker->name,
        'department' => $worker->department,
        'location' => $worker->location,
        'status' => 'checked-out',
        'checked_in_at' => Carbon::parse('2026-04-02 08:00:00'),
        'checked_out_at' => Carbon::parse('2026-04-02 17:00:00'),
        'duration_minutes' => 540,
    ]);

    $response = $this->get('/api/reports/export?type=attendance&period=weekly');

    $response
        ->assertOk()
        ->assertHeader('content-type', 'text/csv; charset=UTF-8')
        ->assertHeader('content-disposition', 'attachment; filename=attendance-report-weekly-report.csv');

    expect($response->streamedContent())->toContain('"Employee ID",Name,Department,Location,"Present Days","Absent Days","Total Hours","Latest Status"')
        ->toContain('EMP500,"Ana Reyes","Ore Processing","Processing Plant",1,4,9.00,checked-out');
});
