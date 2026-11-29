<?php

use App\Models\AttendanceLog;
use App\Models\Organization;
use App\Models\PayrollRun;
use App\Models\User;
use App\Models\Worker;
use Carbon\Carbon;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;

beforeEach(function () {
    Carbon::setTestNow(Carbon::parse('2026-11-20 04:00:00', 'UTC'));
    $this->withoutMiddleware(ValidateCsrfToken::class);
    $organization = Organization::factory()->create();
    $this->admin = User::factory()->create([
        'role' => 'admin',
        'organization_id' => $organization->id,
    ]);
    $this->actingAs($this->admin);
    $this->worker = Worker::factory()->create([
        'organization_id' => $organization->id,
        'employee_id' => 'EMP200',
        'base_salary' => 21000,
        'deductions' => 1050,
        'work_days' => [1, 2, 3, 4, 5],
        'shift_start_time' => '08:00:00',
        'shift_end_time' => '17:00:00',
        'shift_break_minutes' => 60,
    ]);
});

afterEach(function () {
    Carbon::setTestNow();
});

test('semi monthly payroll calculates attendance penalties overtime and approved holidays before payslip release', function () {
    AttendanceLog::query()->create([
        'organization_id' => $this->worker->organization_id,
        'worker_id' => $this->worker->id,
        'employee_id' => $this->worker->employee_id,
        'name' => $this->worker->name,
        'department' => $this->worker->department,
        'location' => $this->worker->location,
        'status' => 'checked-out',
        'checked_in_at' => Carbon::parse('2026-11-01 23:55:00', 'UTC'),
        'checked_out_at' => Carbon::parse('2026-11-02 10:00:00', 'UTC'),
        'duration_minutes' => 605,
    ]);
    AttendanceLog::query()->create([
        'organization_id' => $this->worker->organization_id,
        'worker_id' => $this->worker->id,
        'employee_id' => $this->worker->employee_id,
        'name' => $this->worker->name,
        'department' => $this->worker->department,
        'location' => $this->worker->location,
        'status' => 'checked-out',
        'checked_in_at' => Carbon::parse('2026-11-03 00:30:00', 'UTC'),
        'checked_out_at' => Carbon::parse('2026-11-03 09:00:00', 'UTC'),
        'duration_minutes' => 510,
    ]);
    AttendanceLog::query()->create([
        'organization_id' => $this->worker->organization_id,
        'worker_id' => $this->worker->id,
        'employee_id' => $this->worker->employee_id,
        'name' => $this->worker->name,
        'department' => $this->worker->department,
        'location' => $this->worker->location,
        'status' => 'checked-out',
        'checked_in_at' => Carbon::parse('2026-11-07 00:00:00', 'UTC'),
        'checked_out_at' => Carbon::parse('2026-11-07 09:00:00', 'UTC'),
        'duration_minutes' => 540,
    ]);

    $response = $this->postJson('/api/payroll/runs', [
        'period_type' => 'semi_monthly',
        'period_start' => '2026-11-01',
        'period_end' => '2026-11-15',
    ])->assertCreated();

    $response->assertJsonPath('data.status', 'draft')
        ->assertJsonPath('data.items.0.absent_days', 8)
        ->assertJsonPath('data.items.0.payable_days', 2)
        ->assertJsonPath('data.items.0.daily_records.0.check_in', '2026-11-02 07:55:00')
        ->assertJsonPath('data.items.0.overtime_minutes', 545)
        ->assertJsonPath('data.items.0.late_minutes', 30)
        ->assertJsonPath('data.items.0.absence_deduction', 8000)
        ->assertJsonPath('data.items.0.late_deduction', 62.5)
        ->assertJsonPath('data.items.0.other_deductions', 500)
        ->assertJsonPath('data.items.0.net_pay', 2856.77);

    $runId = $response->json('data.id');
    $itemId = $response->json('data.items.0.id');

    $this->getJson("/api/payroll/dtr/{$this->worker->id}?start_date=2026-11-01&end_date=2026-11-15")
        ->assertOk()
        ->assertJsonPath('data.timezone', 'Asia/Manila')
        ->assertJsonPath('data.days.0.sessions.0.check_in', '2026-11-02 07:55:00');

    $this->postJson('/api/payroll/runs', [
        'period_type' => 'semi_monthly',
        'period_start' => '2026-11-01',
        'period_end' => '2026-11-15',
    ])->assertStatus(409);

    $this->putJson("/api/payroll/runs/{$runId}/items/{$itemId}", [
        'exempt_dates' => ['2026-11-04'],
    ])->assertOk()
        ->assertJsonPath('data.absent_days', 7)
        ->assertJsonPath('data.payable_days', 3)
        ->assertJsonPath('data.absence_deduction', 7000)
        ->assertJsonPath('data.net_pay', 3856.77);

    $employee = User::factory()->create([
        'role' => 'user',
        'employee_id' => $this->worker->employee_id,
        'organization_id' => $this->worker->organization_id,
    ]);
    $this->actingAs($employee)
        ->getJson('/api/payroll/mine')
        ->assertOk()
        ->assertJsonCount(0, 'data');

    $this->actingAs($this->admin);
    $this->postJson("/api/payroll/runs/{$runId}/approve")
        ->assertOk()
        ->assertJsonPath('data.status', 'approved');

    $this->actingAs($employee)
        ->getJson('/api/payroll/mine')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.net_pay', 3856.77);

    expect(PayrollRun::query()->findOrFail($runId)->status)->toBe('approved');
});

test('weekly payroll requires a monday through sunday period', function () {
    $this->postJson('/api/payroll/runs', [
        'period_type' => 'weekly',
        'period_start' => '2026-11-03',
        'period_end' => '2026-11-09',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors('period_start');
});

test('payroll cannot be approved before its period ends', function () {
    $run = $this->postJson('/api/payroll/runs', [
        'period_type' => 'semi_monthly',
        'period_start' => '2026-11-16',
        'period_end' => '2026-11-30',
    ])->assertCreated()
        ->json('data.id');

    $this->get("/api/payroll/runs/{$run}/approve")
        ->assertOk()
        ->assertSee('method="POST"', false)
        ->assertSee('Confirm approval');

    expect(PayrollRun::query()->findOrFail($run)->status)->toBe('draft');

    $this->postJson("/api/payroll/runs/{$run}/approve")
        ->assertUnprocessable();
});

test('worker schedule can be changed through the admin api', function () {
    $this->putJson("/api/admin/workers/{$this->worker->id}", [
        'work_days' => [1, 2, 3, 4, 5, 6],
        'shift_start_time' => '07:30',
        'shift_end_time' => '16:30',
        'shift_break_minutes' => 45,
    ])->assertOk()
        ->assertJsonPath('data.work_days', [1, 2, 3, 4, 5, 6])
        ->assertJsonPath('data.shift_start_time', '07:30')
        ->assertJsonPath('data.shift_break_minutes', 45);
});
