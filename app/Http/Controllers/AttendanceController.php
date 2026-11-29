<?php

namespace App\Http\Controllers;

use App\Models\AttendanceLog;
use App\Models\PayrollSetting;
use App\Models\User;
use App\Models\Worker;
use App\Services\PayrollCalculator;
use App\Support\ComplianceIssueDetector;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AttendanceController extends Controller
{
    public function __construct(private readonly ComplianceIssueDetector $complianceIssueDetector) {}

    public function scan(Request $request): JsonResponse
    {
        $request->validate([
            'employee_id' => 'required|string',
        ]);

        $employeeId = strtoupper(trim((string) $request->input('employee_id')));

        $worker = Worker::query()
            ->where('employee_id', $employeeId)
            ->first();

        if (! $worker) {
            return response()->json([
                'success' => false,
                'message' => "Employee {$employeeId} not found",
            ], 404);
        }

        $user = User::query()
            ->where('employee_id', $employeeId)
            ->first();

        if (! $user) {
            $user = $this->createUserFromWorker($worker);
        }

        $authenticatedUser = $request->user();
        $isSameUserRescan = $authenticatedUser
            && strtoupper((string) $authenticatedUser->employee_id) === $employeeId;

        if (! $isSameUserRescan) {
            Auth::guard('web')->login($user);
            $request->session()->regenerate();

            $scanResult = $this->toggleAttendance($worker, $employeeId);

            return response()->json([
                'success' => true,
                'message' => $scanResult['message'],
                'data' => [
                    'action' => $scanResult['action'],
                    'attendance' => $scanResult['attendance'],
                    'session' => 'logged_in',
                    'user' => [
                        'id' => $user->id,
                        'name' => $user->name,
                        'employee_id' => $user->employee_id,
                        'role' => $user->role,
                    ],
                ],
            ]);
        }

        $openLog = $this->getOpenLog($employeeId);

        if ($openLog) {
            $scanResult = $this->checkOutWorker($openLog);
            $message = $scanResult['message'].' Session ended.';
            $action = 'checked-out';
            $attendance = $scanResult['attendance'];
        } else {
            $message = "{$worker->name} is already logged out.";
            $action = 'already-logged-out';
            $attendance = null;
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => [
                'action' => $action,
                'attendance' => $attendance,
                'session' => 'logged_out',
                'user' => null,
            ],
        ]);
    }

    public function getWorker(string $employeeId): JsonResponse
    {
        $employeeId = strtoupper(trim($employeeId));

        $worker = Worker::where('employee_id', $employeeId)->first();
        if (! $worker) {
            return response()->json([
                'success' => false,
                'message' => "Employee {$employeeId} not found",
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'employee_id' => $worker->employee_id,
                'name' => $worker->name,
                'department' => $worker->department,
                'location' => $worker->location,
                'status' => $worker->status,
            ],
        ]);
    }

    public function checkIn(Request $request): JsonResponse
    {
        $request->validate([
            'employee_id' => 'required|string',
        ]);

        $employeeId = strtoupper(trim((string) $request->input('employee_id')));

        $worker = Worker::query()->where('employee_id', $employeeId)->first();

        if (! $worker) {
            return response()->json([
                'success' => false,
                'message' => "Employee {$employeeId} not found",
            ], 404);
        }

        $openLog = $this->getOpenLog($employeeId);

        if ($openLog) {
            return response()->json([
                'success' => false,
                'message' => "{$employeeId} is already checked in",
            ], 400);
        }

        $result = $this->checkInWorker($worker, $employeeId);

        return response()->json([
            'success' => true,
            'message' => $result['message'],
            'data' => $result['attendance'],
        ]);
    }

    public function checkOut(Request $request): JsonResponse
    {
        $request->validate([
            'employee_id' => 'required|string',
        ]);

        $employeeId = strtoupper(trim((string) $request->input('employee_id')));
        $openLog = $this->getOpenLog($employeeId);

        if (! $openLog) {
            return response()->json([
                'success' => false,
                'message' => "{$employeeId} is not currently checked in",
            ], 400);
        }

        $result = $this->checkOutWorker($openLog);

        return response()->json([
            'success' => true,
            'message' => $result['message'],
            'data' => $result['attendance'],
        ]);
    }

    public function getStatus(string $employeeId): JsonResponse
    {
        $employeeId = strtoupper(trim($employeeId));

        $log = AttendanceLog::query()
            ->where('employee_id', $employeeId)
            ->latest('checked_in_at')
            ->first();

        if (! $log) {
            return response()->json([
                'success' => false,
                'message' => 'No attendance record found',
            ], 404);
        }

        $data = [
            'employee_id' => $log->employee_id,
            'name' => $log->name,
            'department' => $log->department,
            'location' => $log->location,
            'status' => $log->status,
            'check_in_time' => $log->checked_in_at?->toISOString(),
            'check_out_time' => $log->checked_out_at?->toISOString(),
            'compliance_issues' => $this->complianceIssuesForLog($log),
        ];

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }

public function getEmployeeLogs(string $employeeId, PayrollCalculator $calculator): JsonResponse    {
        $employeeId = strtoupper(trim($employeeId));
        $date = request()->query('date');

        $worker = Worker::query()
            ->where('employee_id', $employeeId)
            ->first();

        if (! $worker) {
            return response()->json([
                'success' => false,
                'message' => "Employee {$employeeId} not found",
            ], 404);
        }

        $logsQuery = AttendanceLog::query()
            ->where('employee_id', $employeeId)
            ->latest('checked_in_at');


        if (is_string($date) && $date !== '') {
            try {
                $localDay = Carbon::parse($date, 'Asia/Manila');
                $logsQuery->whereBetween('checked_in_at', [
                    $localDay->copy()->startOfDay()->utc(),
                    $localDay->copy()->endOfDay()->utc(),
                ]);
            } catch (\Throwable) {
                return response()->json([
                    'success' => false,
                    'message' => 'DTR date must be a valid date.',
                ], 422);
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
$logs = $logsQuery
            ->get()
            ->groupBy(function (AttendanceLog $log): string {
                return $log->checked_in_at
                    ? $log->checked_in_at->copy()->timezone('Asia/Manila')->toDateString()
                    : 'unknown';
            })
->map(function ($dailyLogs, string $date) use ($worker, $calculator, $settings): array {
    $dailyRecord = $this->formatDailyDtrLog($dailyLogs, $date);

    $day = Carbon::parse($date, 'Asia/Manila')->startOfDay();

    $calculation = $calculator->calculate(
        $worker,
        $day,
        $day->copy()->endOfDay(),
        [$date => $dailyLogs->all()],
        [],
        $settings
    );

    $calculatedDay = collect($calculation['daily_records'])
        ->firstWhere('date', $date);

    $dailyRecord['duration_minutes'] = (int) ($calculatedDay['worked_minutes'] ?? 0);

    return $dailyRecord;
})            ->sortByDesc('date')
            ->values();

        return response()->json([
            'success' => true,
            'data' => $logs,
        ]);
    }

    public function getActiveSessions(): JsonResponse
    {
        $now = Carbon::now();
        $logs = AttendanceLog::query()
            ->where('status', 'checked-in')
            ->whereNull('checked_out_at')
            ->orderByDesc('checked_in_at')
            ->get();

        $activeSessions = $logs->map(function (AttendanceLog $log) use ($now) {
            $durationMinutes = $log->checked_in_at
                ? $log->checked_in_at->diffInMinutes($now)
                : null;
            $durationText = $durationMinutes === null
                ? null
                : sprintf('%dh %dm', intdiv($durationMinutes, 60), $durationMinutes % 60);

            return [
                'employee_id' => $log->employee_id,
                'name' => $log->name,
                'department' => $log->department,
                'location' => $log->location,
                'status' => $log->status,
                'check_in_time' => $log->checked_in_at?->toISOString(),
                'check_out_time' => $log->checked_out_at?->toISOString(),
                'duration' => $durationText,
                'compliance_issues' => $this->complianceIssuesForLog($log, $now),
            ];
        })->values();

        return response()->json([
            'success' => true,
            'data' => $activeSessions,
        ]);
    }

    public function getLatestSessions(): JsonResponse
    {
        $sub = AttendanceLog::query()
            ->select('employee_id', DB::raw('MAX(checked_in_at) as max_checked_in_at'))
            ->groupBy('employee_id');

        $logs = AttendanceLog::query()
            ->joinSub($sub, 'latest', function ($join) {
                $join->on('attendance_logs.employee_id', '=', 'latest.employee_id')
                    ->on('attendance_logs.checked_in_at', '=', 'latest.max_checked_in_at');
            })
            ->orderBy('attendance_logs.employee_id')
            ->get([
                'attendance_logs.employee_id',
                'attendance_logs.name',
                'attendance_logs.department',
                'attendance_logs.location',
                'attendance_logs.status',
                'attendance_logs.checked_in_at',
                'attendance_logs.checked_out_at',
                'attendance_logs.duration_minutes',
            ]);

        $data = $logs->map(function ($log) {
            return [
                'employee_id' => $log->employee_id,
                'name' => $log->name,
                'department' => $log->department,
                'location' => $log->location,
                'status' => $log->status,
                'check_in_time' => $log->checked_in_at?->toISOString(),
                'check_out_time' => $log->checked_out_at?->toISOString(),
                'compliance_issues' => $this->complianceIssuesForLog($log),
            ];
        })->values();

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }

    public function getTodaySessions(): JsonResponse
    {
        $this->applyAbsenceDeductionsForToday();

        $today = Carbon::today();

        $sub = AttendanceLog::query()
            ->whereDate('checked_in_at', $today)
            ->select('employee_id', DB::raw('MAX(checked_in_at) as max_checked_in_at'))
            ->groupBy('employee_id');

        $logs = AttendanceLog::query()
            ->joinSub($sub, 'today_latest', function ($join) {
                $join->on('attendance_logs.employee_id', '=', 'today_latest.employee_id')
                    ->on('attendance_logs.checked_in_at', '=', 'today_latest.max_checked_in_at');
            })
            ->orderBy('attendance_logs.employee_id')
            ->get([
                'attendance_logs.employee_id',
                'attendance_logs.name',
                'attendance_logs.department',
                'attendance_logs.location',
                'attendance_logs.status',
                'attendance_logs.checked_in_at',
                'attendance_logs.checked_out_at',
            ]);

        $complianceIssuesByEmployee = AttendanceLog::query()
            ->whereDate('checked_in_at', $today)
            ->orderBy('checked_in_at')
            ->get()
            ->groupBy(fn (AttendanceLog $log) => strtoupper(trim((string) $log->employee_id)))
            ->map(fn ($employeeLogs) => $employeeLogs
                ->flatMap(fn (AttendanceLog $log) => $this->complianceIssuesForLog($log))
                ->values()
                ->all());

        $data = $logs->map(function ($log) use ($complianceIssuesByEmployee) {
            $employeeId = strtoupper(trim((string) $log->employee_id));

            return [
                'employee_id' => $log->employee_id,
                'name' => $log->name,
                'department' => $log->department,
                'location' => $log->location,
                'status' => $log->status,
                'check_in_time' => $log->checked_in_at?->toISOString(),
                'check_out_time' => $log->checked_out_at?->toISOString(),
                'compliance_issues' => $complianceIssuesByEmployee->get($employeeId, []),
            ];
        })->values();

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }

    public function getSuperAdminTodaySessions(): JsonResponse
    {
        $this->applyAbsenceDeductionsForToday();

        $today = Carbon::today();

        $sub = AttendanceLog::query()
            ->where('employee_id', 'like', 'SUPER%')
            ->whereDate('checked_in_at', $today)
            ->select('employee_id', DB::raw('MAX(checked_in_at) as max_checked_in_at'))
            ->groupBy('employee_id');

        $logs = AttendanceLog::query()
            ->where('attendance_logs.employee_id', 'like', 'SUPER%')
            ->joinSub($sub, 'today_latest', function ($join) {
                $join->on('attendance_logs.employee_id', '=', 'today_latest.employee_id')
                    ->on('attendance_logs.checked_in_at', '=', 'today_latest.max_checked_in_at');
            })
            ->orderBy('attendance_logs.employee_id')
            ->get([
                'attendance_logs.employee_id',
                'attendance_logs.name',
                'attendance_logs.department',
                'attendance_logs.location',
                'attendance_logs.status',
                'attendance_logs.checked_in_at',
                'attendance_logs.checked_out_at',
            ]);

        $complianceIssuesByEmployee = AttendanceLog::query()
            ->where('employee_id', 'like', 'SUPER%')
            ->whereDate('checked_in_at', $today)
            ->orderBy('checked_in_at')
            ->get()
            ->groupBy(fn (AttendanceLog $log) => strtoupper(trim((string) $log->employee_id)))
            ->map(fn ($employeeLogs) => $employeeLogs
                ->flatMap(fn (AttendanceLog $log) => $this->complianceIssuesForLog($log))
                ->values()
                ->all());

        $data = $logs->map(function ($log) use ($complianceIssuesByEmployee) {
            $employeeId = strtoupper(trim((string) $log->employee_id));

            return [
                'employee_id' => $log->employee_id,
                'name' => $log->name,
                'department' => $log->department,
                'location' => $log->location,
                'status' => $log->status,
                'check_in_time' => $log->checked_in_at?->toISOString(),
                'check_out_time' => $log->checked_out_at?->toISOString(),
                'compliance_issues' => $complianceIssuesByEmployee->get($employeeId, []),
            ];
        })->values();

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }

    protected function applyAbsenceDeductionsForToday(): void
    {
        $now = Carbon::now();
        $today = $now->toDateString();

        // Only auto-apply after the end of the afternoon shift (5:00 PM local time).
        $workdayEnd = Carbon::today()->setTime(17, 0, 0);
        if ($now->lt($workdayEnd)) {
            return;
        }

        $settings = PayrollSetting::query()->first();
        $workingDaysPerWeek = max(1, (int) ($settings?->working_days_per_week ?? 5));
        $estimatedMonthlyWorkingDays = max(1, $workingDaysPerWeek * 4);

        $presentEmployeeIds = AttendanceLog::query()
            ->whereDate('checked_in_at', $today)
            ->distinct()
            ->pluck('employee_id')
            ->map(fn ($id) => strtoupper(trim((string) $id)))
            ->filter()
            ->values();

        Worker::query()
            ->where('status', 'active')
            ->where(function ($query) use ($today): void {
                $query->whereDate('last_absence_deduction_on', '!=', $today)
                    ->orWhereNull('last_absence_deduction_on');
            })
            ->get()
            ->each(function (Worker $worker) use ($presentEmployeeIds, $today, $estimatedMonthlyWorkingDays): void {
                $employeeId = strtoupper(trim((string) $worker->employee_id));

                if ($employeeId === '' || $presentEmployeeIds->contains($employeeId)) {
                    return;
                }

                $dailyRate = round(((float) $worker->base_salary) / $estimatedMonthlyWorkingDays, 2);
                if ($dailyRate <= 0) {
                    return;
                }

                $worker->update([
                    'deductions' => round(((float) $worker->deductions) + $dailyRate, 2),
                    'last_absence_deduction_on' => $today,
                ]);
            });
    }

    protected function formatDailyDtrLog(Collection $dailyLogs, string $date): array
    {
        $logs = $dailyLogs
            ->sortBy('checked_in_at')
            ->values();
        $firstLog = $logs->first();
        $lastLog = $logs->last();

        $amLogs = $logs->filter(fn (AttendanceLog $log): bool => $this->isMorningDtrLog($log));
        $pmLogs = $logs->reject(fn (AttendanceLog $log): bool => $this->isMorningDtrLog($log));

        $sessions = $logs->map(function (AttendanceLog $log): array {
            return [
                'check_in_at' => $log->checked_in_at?->toISOString(),
                'check_out_at' => $log->checked_out_at?->toISOString(),
                'duration_minutes' => $this->durationMinutesForLog($log),
                'status' => $log->status,
            ];
        })->values();

        return [
            'id' => $date,
            'date' => $date,
            'employee_id' => $firstLog?->employee_id,
            'name' => $firstLog?->name,
            'department' => $firstLog?->department,
            'location' => $firstLog?->location,
            'status' => $logs->contains(fn (AttendanceLog $log): bool => $log->status === 'checked-in') ? 'checked-in' : 'checked-out',
            'checked_in_at' => $firstLog?->checked_in_at?->toISOString(),
            'checked_out_at' => $lastLog?->checked_out_at?->toISOString(),
            'am_checked_in_at' => $amLogs->first()?->checked_in_at?->toISOString(),
            'am_checked_out_at' => $this->latestCheckedOutAt($amLogs)?->toISOString(),
            'pm_checked_in_at' => $pmLogs->first()?->checked_in_at?->toISOString(),
            'pm_checked_out_at' => $this->latestCheckedOutAt($pmLogs)?->toISOString(),
            'duration_minutes' => $logs->sum(fn (AttendanceLog $log): int => $this->durationMinutesForLog($log)),
            'sessions' => $sessions,
        ];
    }

    protected function isMorningDtrLog(AttendanceLog $log): bool
    {
        if (! $log->checked_in_at) {
            return true;
        }

        return $log->checked_in_at->copy()->timezone('Asia/Manila')->hour < 12;
    }

    protected function latestCheckedOutAt(Collection $logs): ?Carbon
    {
        return $logs
            ->filter(fn (AttendanceLog $log): bool => $log->checked_out_at !== null)
            ->sortByDesc('checked_out_at')
            ->first()
            ?->checked_out_at;
    }

    protected function durationMinutesForLog(AttendanceLog $log): int
    {
        if ($log->duration_minutes !== null) {
            return (int) $log->duration_minutes;
        }

        if ($log->checked_in_at && $log->checked_out_at) {
            return (int) $log->checked_in_at->diffInMinutes($log->checked_out_at);
        }

        return 0;
    }

    protected function toggleAttendance(Worker $worker, string $employeeId): array
    {
        $openLog = $this->getOpenLog($employeeId);

        if ($openLog) {
            $result = $this->checkOutWorker($openLog);

            return [
                'action' => 'checked-out',
                'message' => $result['message'],
                'attendance' => $result['attendance'],
            ];
        }

        $result = $this->checkInWorker($worker, $employeeId);

        return [
            'action' => 'checked-in',
            'message' => $result['message'],
            'attendance' => $result['attendance'],
        ];
    }

    protected function getOpenLog(string $employeeId): ?AttendanceLog
    {
        return AttendanceLog::query()
            ->where('employee_id', $employeeId)
            ->where('status', 'checked-in')
            ->whereNull('checked_out_at')
            ->latest('checked_in_at')
            ->first();
    }

    protected function checkInWorker(Worker $worker, string $employeeId): array
    {
        $checkInTime = Carbon::now();

        $log = AttendanceLog::query()->create([
            'organization_id' => $worker->organization_id,
            'employee_id' => $employeeId,
            'worker_id' => $worker->id,
            'name' => $worker->name,
            'department' => $worker->department,
            'location' => $worker->location,
            'status' => 'checked-in',
            'checked_in_at' => $checkInTime,
            'checked_out_at' => null,
            'duration_minutes' => null,
        ]);

        return [
            'message' => "{$worker->name} checked in successfully at {$checkInTime->copy()->timezone('Asia/Manila')->format('h:i A')}",
            'attendance' => [
                'employee_id' => $log->employee_id,
                'name' => $log->name,
                'department' => $log->department,
                'location' => $log->location,
                'status' => $log->status,
                'check_in_time' => $log->checked_in_at?->toISOString(),
                'check_out_time' => $log->checked_out_at?->toISOString(),
                'compliance_issues' => $this->complianceIssuesForLog($log),
            ],
        ];
    }

    protected function checkOutWorker(AttendanceLog $openLog): array
    {
        $checkOutTime = Carbon::now();
        $durationMinutes = $openLog->checked_in_at
            ? $openLog->checked_in_at->diffInMinutes($checkOutTime)
            : null;

        $openLog->update([
            'status' => 'checked-out',
            'checked_out_at' => $checkOutTime,
            'duration_minutes' => $durationMinutes,
        ]);

        $durationText = $durationMinutes === null
            ? null
            : sprintf('%dh %dm', intdiv($durationMinutes, 60), $durationMinutes % 60);

        $attendanceData = [
            'employee_id' => $openLog->employee_id,
            'name' => $openLog->name,
            'department' => $openLog->department,
            'location' => $openLog->location,
            'status' => $openLog->status,
            'check_in_time' => $openLog->checked_in_at?->toISOString(),
            'check_out_time' => $openLog->checked_out_at?->toISOString(),
            'duration' => $durationText,
            'compliance_issues' => $this->complianceIssuesForLog($openLog, $checkOutTime),
        ];

        return [
            'message' => $durationText
                ? "{$attendanceData['name']} checked out. Duration: {$durationText}"
                : "{$attendanceData['name']} checked out.",
            'attendance' => $attendanceData,
        ];
    }

    protected function createUserFromWorker(Worker $worker): User
    {
        $employeeId = strtoupper(trim((string) $worker->employee_id));
        $lastName = $this->deriveLastName((string) $worker->name, $employeeId);
        $email = $this->deriveEmailFromName((string) $worker->name, $employeeId);

        $existingEmailOwner = User::query()->where('email', $email)->first();
        if ($existingEmailOwner && strtoupper((string) $existingEmailOwner->employee_id) !== $employeeId) {
            $email = str_replace('@example.com', '+'.Str::lower($employeeId).'@example.com', $email);
        }

        return User::query()->create([
            'organization_id' => $worker->organization_id,
            'name' => $worker->name,
            'email' => $email,
            'employee_id' => $employeeId,
            'password' => $lastName,
            'role' => 'user',
            'email_verified_at' => now(),
            'remember_token' => Str::random(60),
        ]);
    }

    /**
     * @return array<int, array<string, string>>
     */
    protected function complianceIssuesForLog(AttendanceLog $log, ?Carbon $now = null): array
    {
        return $this->complianceIssueDetector->forLog($log, $now);
    }

    protected function deriveLastName(string $fullName, string $fallback): string
    {
        $name = trim($fullName);
        if ($name === '') {
            return $fallback;
        }

        $parts = preg_split('/\s+/', $name) ?: [];
        $suffixes = ['JR', 'JR.', 'SR', 'SR.', 'II', 'III', 'IV', 'V'];

        for ($i = count($parts) - 1; $i >= 0; $i--) {
            $token = trim((string) $parts[$i]);
            $token = trim($token, ".,;:()[]{}\"'");
            if ($token === '') {
                continue;
            }

            if (in_array(strtoupper($token), $suffixes, true)) {
                continue;
            }

            $clean = preg_replace('/[^A-Za-z0-9]/', '', $token) ?: '';
            if ($clean !== '') {
                return $clean;
            }
        }

        return $fallback;
    }

    protected function deriveEmailFromName(string $fullName, string $employeeId): string
    {
        $localPart = Str::lower(str_replace(' ', '.', trim($fullName)));
        $localPart = preg_replace('/[^a-z0-9\.]/', '', (string) $localPart) ?: Str::lower($employeeId);

        return $localPart.'@example.com';
    }
}
