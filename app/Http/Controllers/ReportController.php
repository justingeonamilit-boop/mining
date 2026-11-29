<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReportRequest;
use App\Models\AttendanceLog;
use App\Models\PayrollSetting;
use App\Models\Worker;
use App\Support\ComplianceIssueDetector;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(private readonly ComplianceIssueDetector $complianceIssueDetector) {}

    public function index(ReportRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $report = $this->generateReportData($validated['type'], $validated['period']);

        return response()->json([
            'success' => true,
            'data' => $report,
        ]);
    }

    public function export(ReportRequest $request): StreamedResponse
    {
        $validated = $request->validated();
        $report = $this->generateReportData($validated['type'], $validated['period']);
        $filename = str($report['title'])
            ->lower()
            ->replace(' ', '-')
            ->append('-'.$validated['period'].'-report.csv')
            ->toString();

        return response()->streamDownload(function () use ($report): void {
            $stream = fopen('php://output', 'wb');

            if ($stream === false) {
                return;
            }

            fputcsv($stream, array_column($report['columns'], 'label'));

            foreach ($report['rows'] as $row) {
                fputcsv($stream, collect($report['columns'])
                    ->map(fn (array $column): string => $this->formatExportValue($row[$column['key']] ?? null, $column['format'] ?? null))
                    ->all());
            }

            fclose($stream);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function generateReportData(string $type, string $period): array
    {
        [$startDate, $endDate] = $this->resolveDateRange($period);
        $workers = Worker::query()->orderBy('employee_id')->get();
        $attendanceLogs = AttendanceLog::query()
            ->whereBetween('checked_in_at', [$startDate->copy()->startOfDay(), $endDate->copy()->endOfDay()])
            ->orderBy('employee_id')
            ->orderBy('checked_in_at')
            ->get();
        $payrollSettings = PayrollSetting::query()->first();

        $report = match ($type) {
            'attendance' => $this->buildAttendanceReport($workers, $attendanceLogs, $startDate, $endDate),
            'payroll' => $this->buildPayrollReport($workers, $payrollSettings, $period),
            'compliance' => $this->buildComplianceReport($workers, $attendanceLogs, $startDate, $endDate),
            'summary' => $this->buildSummaryReport($workers, $attendanceLogs, $payrollSettings, $period, $startDate, $endDate),
        };

        return [
            ...$report,
            'type' => $type,
            'period' => $period,
            'period_label' => $this->formatDateRangeLabel($startDate, $endDate, $period),
        ];
    }

    private function resolveDateRange(string $period): array
    {
        $today = Carbon::today();

        return match ($period) {
            'daily' => [$today->copy(), $today->copy()],
            'weekly' => [$today->copy()->startOfWeek(), $today->copy()->endOfWeek()],
            'monthly' => [$today->copy()->startOfMonth(), $today->copy()->endOfMonth()],
            'yearly' => [$today->copy()->startOfYear(), $today->copy()->endOfYear()],
        };
    }

    private function formatDateRangeLabel(Carbon $startDate, Carbon $endDate, string $period): string
    {
        return match ($period) {
            'daily' => $startDate->format('F j, Y'),
            'weekly' => $startDate->format('M j, Y').' - '.$endDate->format('M j, Y'),
            'monthly' => $startDate->format('F Y'),
            'yearly' => $startDate->format('Y'),
        };
    }

    private function buildAttendanceReport(Collection $workers, Collection $attendanceLogs, Carbon $startDate, Carbon $endDate): array
    {
        $logsByEmployee = $attendanceLogs->groupBy('employee_id');
        $expectedWorkingDays = $this->countWorkingDays($startDate, $endDate);

        $rows = $workers->map(function (Worker $worker) use ($logsByEmployee, $expectedWorkingDays): array {
            $logs = $logsByEmployee->get($worker->employee_id, collect());
            $presentDays = $logs
                ->filter(fn (AttendanceLog $log) => $log->checked_in_at !== null)
                ->map(fn (AttendanceLog $log) => $log->checked_in_at->toDateString())
                ->unique()
                ->count();
            $totalHours = round($logs->sum(fn (AttendanceLog $log) => (float) ($log->duration_minutes ?? 0)) / 60, 2);
            $latestLog = $logs->last();

            return [
                'employee_id' => $worker->employee_id,
                'name' => $worker->name,
                'department' => $worker->department,
                'location' => $worker->location,
                'present_days' => $presentDays,
                'absent_days' => max($expectedWorkingDays - $presentDays, 0),
                'total_hours' => $totalHours,
                'latest_status' => $latestLog?->status ?? 'no-record',
            ];
        })->values()->all();

        return [
            'title' => 'Attendance Report',
            'columns' => [
                ['key' => 'employee_id', 'label' => 'Employee ID'],
                ['key' => 'name', 'label' => 'Name'],
                ['key' => 'department', 'label' => 'Department'],
                ['key' => 'location', 'label' => 'Location'],
                ['key' => 'present_days', 'label' => 'Present Days'],
                ['key' => 'absent_days', 'label' => 'Absent Days'],
                ['key' => 'total_hours', 'label' => 'Total Hours'],
                ['key' => 'latest_status', 'label' => 'Latest Status'],
            ],
            'rows' => $rows,
        ];
    }

    private function buildPayrollReport(Collection $workers, ?PayrollSetting $payrollSettings, string $period): array
    {
        $workingDaysPerWeek = max((int) ($payrollSettings?->working_days_per_week ?? 5), 1);
        $monthlyWorkingDays = max($workingDaysPerWeek * 4, 1);
        $multiplier = match ($period) {
            'daily' => 1 / $monthlyWorkingDays,
            'weekly' => 1 / 4,
            'monthly' => 1,
            'yearly' => 12,
        };

        $taxRate = (float) ($payrollSettings?->tax_rate ?? 0);
        $sssRate = (float) ($payrollSettings?->sss_rate ?? 0);
        $philhealthRate = (float) ($payrollSettings?->philhealth_rate ?? 0);
        $pagibigRate = (float) ($payrollSettings?->pagibig_rate ?? 0);

        $rows = $workers->map(function (Worker $worker) use ($multiplier, $taxRate, $sssRate, $philhealthRate, $pagibigRate): array {
            $grossPay = round((float) $worker->base_salary * $multiplier, 2);
            $manualDeductions = round((float) $worker->deductions * $multiplier, 2);
            $governmentDeductions = round($grossPay * (($taxRate + $sssRate + $philhealthRate + $pagibigRate) / 100), 2);
            $netPay = round($grossPay - $manualDeductions - $governmentDeductions, 2);

            return [
                'employee_id' => $worker->employee_id,
                'name' => $worker->name,
                'department' => $worker->department,
                'gross_pay' => $grossPay,
                'deductions' => round($manualDeductions + $governmentDeductions, 2),
                'net_pay' => $netPay,
                'status' => $worker->status,
            ];
        })->values()->all();

        return [
            'title' => 'Payroll Report',
            'columns' => [
                ['key' => 'employee_id', 'label' => 'Employee ID'],
                ['key' => 'name', 'label' => 'Name'],
                ['key' => 'department', 'label' => 'Department'],
                ['key' => 'gross_pay', 'label' => 'Gross Pay', 'format' => 'currency'],
                ['key' => 'deductions', 'label' => 'Deductions', 'format' => 'currency'],
                ['key' => 'net_pay', 'label' => 'Net Pay', 'format' => 'currency'],
                ['key' => 'status', 'label' => 'Status'],
            ],
            'rows' => $rows,
        ];
    }

    private function buildComplianceReport(Collection $workers, Collection $attendanceLogs, Carbon $startDate, Carbon $endDate): array
    {
        $workersByEmployeeId = $workers->keyBy('employee_id');
        $now = Carbon::now();

        $rows = $attendanceLogs
            ->flatMap(function (AttendanceLog $log) use ($workersByEmployeeId, $now): array {
                $worker = $workersByEmployeeId->get($log->employee_id);

                return collect($this->complianceIssueDetector->forLog($log, $now))
                    ->map(fn (array $issue): array => [
                        'employee_id' => $issue['employee_id'],
                        'name' => $issue['employee_name'],
                        'department' => $worker?->department ?? $log->department,
                        'type' => $issue['type'],
                        'description' => $issue['description'],
                        'status' => $issue['status'],
                        'date' => $issue['date'],
                    ])
                    ->all();
            })
            ->values()
            ->all();

        return [
            'title' => 'Compliance Report',
            'columns' => [
                ['key' => 'employee_id', 'label' => 'Employee ID'],
                ['key' => 'name', 'label' => 'Name'],
                ['key' => 'department', 'label' => 'Department'],
                ['key' => 'type', 'label' => 'Issue Type'],
                ['key' => 'description', 'label' => 'Description'],
                ['key' => 'status', 'label' => 'Status'],
                ['key' => 'date', 'label' => 'Date'],
            ],
            'rows' => $rows,
        ];
    }

    private function buildSummaryReport(Collection $workers, Collection $attendanceLogs, ?PayrollSetting $payrollSettings, string $period, Carbon $startDate, Carbon $endDate): array
    {
        $logsByDepartment = $attendanceLogs->groupBy('department');
        $workersByDepartment = $workers->groupBy('department');
        $workingDaysPerWeek = max((int) ($payrollSettings?->working_days_per_week ?? 5), 1);
        $monthlyWorkingDays = max($workingDaysPerWeek * 4, 1);
        $payMultiplier = match ($period) {
            'daily' => 1 / $monthlyWorkingDays,
            'weekly' => 1 / 4,
            'monthly' => 1,
            'yearly' => 12,
        };
        $expectedWorkingDays = max($this->countWorkingDays($startDate, $endDate), 1);

        $rows = $workersByDepartment->map(function (Collection $departmentWorkers, string $department) use ($logsByDepartment, $payMultiplier, $expectedWorkingDays): array {
            $logs = $logsByDepartment->get($department, collect());
            $presentDays = $logs
                ->filter(fn (AttendanceLog $log) => $log->checked_in_at !== null)
                ->groupBy('employee_id')
                ->map(fn (Collection $employeeLogs) => $employeeLogs->map(fn (AttendanceLog $log) => $log->checked_in_at->toDateString())->unique()->count())
                ->sum();
            $totalHours = round($logs->sum(fn (AttendanceLog $log) => (float) ($log->duration_minutes ?? 0)) / 60, 2);
            $estimatedPayroll = round($departmentWorkers->sum(fn (Worker $worker) => ((float) $worker->base_salary - (float) $worker->deductions) * $payMultiplier), 2);
            $maxPossibleDays = max($departmentWorkers->count() * $expectedWorkingDays, 1);
            $attendanceRate = round(($presentDays / $maxPossibleDays) * 100, 2);

            return [
                'department' => $department,
                'worker_count' => $departmentWorkers->count(),
                'present_days' => $presentDays,
                'attendance_rate' => $attendanceRate,
                'total_hours' => $totalHours,
                'estimated_payroll' => $estimatedPayroll,
            ];
        })->values()->all();

        return [
            'title' => 'Summary Report',
            'columns' => [
                ['key' => 'department', 'label' => 'Department'],
                ['key' => 'worker_count', 'label' => 'Workers'],
                ['key' => 'present_days', 'label' => 'Present Days'],
                ['key' => 'attendance_rate', 'label' => 'Attendance Rate', 'format' => 'percent'],
                ['key' => 'total_hours', 'label' => 'Total Hours'],
                ['key' => 'estimated_payroll', 'label' => 'Estimated Payroll', 'format' => 'currency'],
            ],
            'rows' => $rows,
        ];
    }

    private function countWorkingDays(Carbon $startDate, Carbon $endDate): int
    {
        return collect(CarbonPeriod::create($startDate, $endDate))
            ->filter(fn (Carbon $date) => $date->isWeekday())
            ->count();
    }

    private function formatExportValue(mixed $value, ?string $format): string
    {
        if ($format === 'currency') {
            return number_format((float) ($value ?? 0), 2, '.', '');
        }

        if ($format === 'percent') {
            return number_format((float) ($value ?? 0), 2, '.', '').'%';
        }

        if (is_float($value)) {
            return number_format($value, 2, '.', '');
        }

        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        return (string) ($value ?? '-');
    }
}
