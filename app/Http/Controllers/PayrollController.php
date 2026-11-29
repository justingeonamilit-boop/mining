<?php

namespace App\Http\Controllers;

use App\Models\AttendanceLog;
use App\Models\PayrollItem;
use App\Models\PayrollRun;
use App\Models\PayrollSetting;
use App\Models\Worker;
use App\Services\PayrollCalculator;
use App\Support\TenantAccess;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PayrollController extends Controller
{
    public function index(): JsonResponse
    {
        $organizationId = TenantAccess::organizationIdFor(request());

        $runs = PayrollRun::query()
            ->where('organization_id', $organizationId)
            ->withCount('items')
            ->latest('period_start')
            ->limit(20)
            ->get();

        return response()->json(['success' => true, 'data' => $runs]);
    }

    public function store(Request $request, PayrollCalculator $calculator): JsonResponse
    {
        $validated = $request->validate([
            'period_type' => ['required', 'in:weekly,semi_monthly'],
            'period_start' => ['required', 'date_format:Y-m-d'],
            'period_end' => ['required', 'date_format:Y-m-d', 'after_or_equal:period_start'],
        ]);
        $start = Carbon::parse($validated['period_start'], 'Asia/Manila')->startOfDay();
        $end = Carbon::parse($validated['period_end'], 'Asia/Manila')->startOfDay();
        $this->validatePeriod($validated['period_type'], $start, $end);

        $organizationId = TenantAccess::organizationIdFor($request);
        $overlappingRun = PayrollRun::query()
            ->where('organization_id', $organizationId)
            ->whereDate('period_start', '<=', $end->toDateString())
            ->whereDate('period_end', '>=', $start->toDateString())
            ->first();

        if ($overlappingRun) {
            return response()->json([
                'success' => false,
                'message' => 'A payroll run already exists that overlaps with this period. Please choose a non-overlapping period.',
                'data' => $overlappingRun,
            ], 409);
        }

        $run = DB::transaction(function () use ($calculator, $end, $organizationId, $start, $validated): PayrollRun {
            $run = PayrollRun::query()->create([
                'organization_id' => $organizationId,
                'period_type' => $validated['period_type'],
                'period_start' => $start->toDateString(),
                'period_end' => $end->toDateString(),
                'status' => 'draft',
            ]);
            $workers = Worker::query()
                ->where('organization_id', $organizationId)
                ->where('status', 'active')
                ->orderBy('name')
                ->get();
            $settings = PayrollSetting::query()->firstOrCreate([], [
                'payday' => 15,
                'tax_rate' => 0,
                'sss_rate' => 0,
                'philhealth_rate' => 0,
                'pagibig_rate' => 0,
                'overtime_rate' => 1.25,
                'working_hours_per_day' => 8,
                'working_days_per_week' => 5,
            ]);
            $logsByWorker = $this->logsByWorkerAndDate($workers->pluck('id')->all(), $start, $end);

            foreach ($workers as $worker) {
                $calculation = $calculator->calculate(
                    $worker,
                    $start,
                    $end,
                    $logsByWorker[$worker->id] ?? [],
                    [],
                    $settings,
                );
                $run->items()->create([
                    'worker_id' => $worker->id,
                    'employee_id' => $worker->employee_id,
                    'worker_name' => $worker->name,
                    ...$calculation,
                ]);
            }

            return $run;
        });

        return response()->json([
            'success' => true,
            'data' => $run->load('items'),
        ], 201);
    }

    

    public function samplePreview(Request $request, PayrollCalculator $calculator): JsonResponse
    {
        $validated = $request->validate([
            'worker_id' => ['required', 'integer'],
            'period_start' => ['required', 'date_format:Y-m-d'],
            'period_end' => ['required', 'date_format:Y-m-d', 'after_or_equal:period_start'],
        ]);

        $organizationId = TenantAccess::organizationIdFor($request);

        $worker = Worker::query()
            ->where('organization_id', $organizationId)
            ->where('status', 'active')
            ->findOrFail((int) $validated['worker_id']);

        $start = Carbon::parse($validated['period_start'], 'Asia/Manila')->startOfDay();
        $end = Carbon::parse($validated['period_end'], 'Asia/Manila')->startOfDay();

        $logsByDate = AttendanceLog::query()
            ->where('organization_id', $organizationId)
            ->where('worker_id', $worker->id)
            ->whereBetween('checked_in_at', [
                $start->copy()->startOfDay()->utc(),
                $end->copy()->endOfDay()->utc(),
            ])
            ->where('location', 'like', '[SAMPLE] %')
            ->orderBy('checked_in_at')
            ->get()
            ->groupBy(fn (AttendanceLog $log): string =>
                $log->checked_in_at?->copy()->timezone('Asia/Manila')->toDateString() ?? 'unknown'
            )
            ->map(fn ($dailyLogs): array => $dailyLogs->all())
            ->all();

        $settings = PayrollSetting::query()->firstOrCreate([], [
            'payday' => 15,
            'tax_rate' => 0,
            'sss_rate' => 0,
            'philhealth_rate' => 0,
            'pagibig_rate' => 0,
            'overtime_rate' => 1.25,
            'working_hours_per_day' => 8,
            'working_days_per_week' => 5,
        ]);

        $calculation = $calculator->calculate(
            $worker,
            $start,
            $end,
            $logsByDate,
            [],
            $settings,
        );

        return response()->json([
            'success' => true,
            'data' => [
                'worker_id' => $worker->id,
                'worker_name' => $worker->name,
                'employee_id' => $worker->employee_id,
                'period_start' => $start->toDateString(),
                'period_end' => $end->toDateString(),
                'sample_records_only' => true,
                ...$calculation,
            ],
        ]);
    }

public function show(PayrollRun $payrollRun): JsonResponse
    {
        $this->ensureRunIsInOrganization($payrollRun);

        return response()->json([
            'success' => true,
            'data' => $payrollRun->load('items'),
        ]);
    }

    public function approvalForm(PayrollRun $payrollRun): Response
    {
        $this->ensureRunIsInOrganization($payrollRun);

        return response()->view('payroll.approval', [
            'payrollRun' => $payrollRun->loadCount('items'),
        ]);
    }

    public function updateItem(Request $request, PayrollRun $payrollRun, PayrollItem $payrollItem, PayrollCalculator $calculator): JsonResponse
    {
        $this->ensureRunIsInOrganization($payrollRun);
        abort_unless($payrollItem->payroll_run_id === $payrollRun->id, 404);
        abort_unless($payrollRun->status === 'draft', 409, 'Approved payroll runs cannot be changed.');

        $validated = $request->validate([
            'exempt_dates' => ['present', 'array'],
            'exempt_dates.*' => ['required', 'date_format:Y-m-d', 'distinct'],
        ]);
        $start = Carbon::parse($payrollRun->period_start->toDateString(), 'Asia/Manila')->startOfDay();
        $end = Carbon::parse($payrollRun->period_end->toDateString(), 'Asia/Manila')->startOfDay();

        foreach ($validated['exempt_dates'] as $date) {
            if ($date < $start->toDateString() || $date > $end->toDateString()) {
                throw ValidationException::withMessages([
                    'exempt_dates' => 'Excused dates must fall within the payroll period.',
                ]);
            }
        }

        $worker = Worker::query()
            ->where('organization_id', $payrollRun->organization_id)
            ->findOrFail($payrollItem->worker_id);
        $workDays = array_map('intval', $worker->work_days ?: [1, 2, 3, 4, 5]);
        foreach ($validated['exempt_dates'] as $date) {
            if (! in_array(Carbon::parse($date, 'Asia/Manila')->dayOfWeekIso, $workDays, true)) {
                throw ValidationException::withMessages([
                    'exempt_dates' => 'Only scheduled workdays can be marked as approved leave or holidays.',
                ]);
            }
        }
        $settings = PayrollSetting::query()->firstOrCreate([], [
            'payday' => 15,
            'tax_rate' => 0,
            'sss_rate' => 0,
            'philhealth_rate' => 0,
            'pagibig_rate' => 0,
            'overtime_rate' => 1.25,
            'working_hours_per_day' => 8,
            'working_days_per_week' => 5,
        ]);
        $logsByDate = $this->logsByWorkerAndDate([$worker->id], $start, $end)[$worker->id] ?? [];
        $payrollItem->update([
            ...$calculator->calculate($worker, $start, $end, $logsByDate, $validated['exempt_dates'], $settings),
            'exempt_dates' => $validated['exempt_dates'],
        ]);

        return response()->json(['success' => true, 'data' => $payrollItem->fresh()]);
    }

    public function approve(Request $request, PayrollRun $payrollRun): JsonResponse
    {
        $this->ensureRunIsInOrganization($payrollRun);
        abort_unless($payrollRun->status === 'draft', 409, 'Only draft payroll runs can be approved.');
        abort_if($payrollRun->items()->doesntExist(), 422, 'Payroll run has no employees to approve.');
        abort_if(
            Carbon::parse($payrollRun->period_end->toDateString(), 'Asia/Manila')->isFuture(),
            422,
            'Payroll cannot be approved before its period ends.',
        );

        $payrollRun->update([
            'status' => 'approved',
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
        ]);

        return response()->json(['success' => true, 'data' => $payrollRun->load('items')]);
    }

public function mine(Request $request, PayrollCalculator $calculator): JsonResponse
{
    $organizationId = TenantAccess::organizationIdFor($request);

    $items = PayrollItem::query()
        ->where('employee_id', $request->user()->employee_id)
        ->whereHas('run', fn ($query) => $query
            ->where('status', 'approved')
            ->where('organization_id', $organizationId))
        ->with(['run:id,organization_id,period_type,period_start,period_end,approved_at', 'worker'])
        ->latest()
        ->get();

    $settings = PayrollSetting::query()->firstOrCreate([], [
        'payday' => 15,
        'tax_rate' => 0,
        'sss_rate' => 0,
        'philhealth_rate' => 0,
        'pagibig_rate' => 0,
        'overtime_rate' => 1.25,
        'working_hours_per_day' => 8,
        'working_days_per_week' => 5,
    ]);

    foreach ($items as $item) {
        if (!$item->worker || !$item->run) {
            continue;
        }

        $start = Carbon::parse($item->run->period_start, 'Asia/Manila')->startOfDay();
        $end = Carbon::parse($item->run->period_end, 'Asia/Manila')->startOfDay();

        $logsByDate = AttendanceLog::query()
            ->where('organization_id', $organizationId)
            ->where('worker_id', $item->worker_id)
            ->whereBetween('checked_in_at', [
                $start->copy()->utc(),
                $end->copy()->endOfDay()->utc(),
            ])
            ->where(function ($query) {
                $query->whereNull('location')
                    ->orWhere('location', 'not like', '[SAMPLE] %');
            })
            ->orderBy('checked_in_at')
            ->get()
            ->groupBy(fn (AttendanceLog $log): string =>
                $log->checked_in_at?->copy()->timezone('Asia/Manila')->toDateString() ?? 'unknown'
            )
            ->map(fn ($dailyLogs): array => $dailyLogs->all())
            ->all();

        $calculation = $calculator->calculate(
            $item->worker,
            $start,
            $end,
            $logsByDate,
            [],
            $settings
        );

        $item->worked_minutes = $calculation['worked_minutes'];
    }

    return response()->json(['success' => true, 'data' => $items]);
    }

    public function dtr(Request $request, Worker $worker): JsonResponse
    {
        abort_unless($worker->organization_id === TenantAccess::organizationIdFor($request), 404);
        $validated = $request->validate([
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
        ]);
        $start = Carbon::parse($validated['start_date'], 'Asia/Manila')->startOfDay();
        $end = Carbon::parse($validated['end_date'], 'Asia/Manila')->endOfDay();
        $logs = AttendanceLog::query()
            ->where('worker_id', $worker->id)
            ->whereBetween('checked_in_at', [$start->copy()->utc(), $end->copy()->utc()])
            ->orderBy('checked_in_at')
            ->get()
            ->groupBy(fn (AttendanceLog $log): string => $log->checked_in_at?->copy()->timezone('Asia/Manila')->toDateString() ?? 'unknown')
            ->map(fn ($dailyLogs, string $date): array => [
                'date' => $date,
                'sessions' => $dailyLogs->map(fn (AttendanceLog $log): array => [
                    'check_in' => $log->checked_in_at?->copy()->timezone('Asia/Manila')->format('Y-m-d H:i:s'),
                    'check_out' => $log->checked_out_at?->copy()->timezone('Asia/Manila')->format('Y-m-d H:i:s'),
                    'worked_minutes' => $log->duration_minutes,
                ])->values(),
            ])->values();

        return response()->json(['success' => true, 'data' => [
            'worker' => ['name' => $worker->name, 'employee_id' => $worker->employee_id],
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
            'timezone' => 'Asia/Manila',
            'days' => $logs,
        ]]);
    }

    private function validatePeriod(string $periodType, Carbon $start, Carbon $end): void
    {
        $valid = $periodType === 'weekly'
            ? $start->dayOfWeekIso === 1 && $end->toDateString() === $start->copy()->addDays(6)->toDateString()
            : (($start->day === 1 && $end->day === 15)
                || ($start->day === 16 && $end->toDateString() === $end->copy()->endOfMonth()->toDateString()));

        if (! $valid) {
            throw ValidationException::withMessages([
                'period_start' => $periodType === 'weekly'
                    ? 'Weekly payroll periods must run Monday through Sunday.'
                    : 'Semi-monthly payroll periods must run from the 1st–15th or 16th–month-end.',
            ]);
        }
    }

    /**
     * @param  list<int>  $workerIds
     * @return array<int, array<string, list<AttendanceLog>>>
     */
    private function logsByWorkerAndDate(array $workerIds, Carbon $start, Carbon $end): array
    {
        if ($workerIds === []) {
            return [];
        }

        return AttendanceLog::query()
            ->whereIn('worker_id', $workerIds)
            ->whereBetween('checked_in_at', [
                $start->copy()->startOfDay()->utc(),
                $end->copy()->endOfDay()->utc(),
            ])
            ->where(function ($query) {
                $query->whereNull('location')
                    ->orWhere('location', 'not like', '[SAMPLE] %');
            })
            ->orderBy('checked_in_at')
            ->get()
            ->groupBy('worker_id')
            ->map(fn ($logs): array => $logs
                ->groupBy(fn (AttendanceLog $log): string => $log->checked_in_at?->copy()->timezone('Asia/Manila')->toDateString() ?? 'unknown')
                ->map(fn ($dailyLogs): array => $dailyLogs->all())
                ->all())
            ->all();
    }

    private function ensureRunIsInOrganization(PayrollRun $payrollRun): void
    {
        abort_unless($payrollRun->organization_id === TenantAccess::organizationIdFor(request()), 404);
    }
}
