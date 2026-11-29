<?php

namespace App\Services;

use App\Models\AttendanceLog;
use App\Models\PayrollSetting;
use App\Models\Worker;
use Carbon\Carbon;

class PayrollCalculator
{
    /**
     * Calculate pay using actual worked minutes within the approved shifts.
     *
     * Paid shifts:
     * Morning:   8:00 AM - 11:00 AM
     * Afternoon: 1:00 PM - 5:00 PM
     *
     * Hourly rate: ₱70
     * Maximum paid time: 420 minutes per scheduled day
     *
     * @param array<string, list<AttendanceLog>> $logsByDate
     * @param list<string> $exemptDates
     * @return array<string, mixed>
     */
    public function calculate(
        Worker $worker,
        Carbon $start,
        Carbon $end,
        array $logsByDate,
        array $exemptDates,
        PayrollSetting $settings
    ): array {
        $timezone = 'Asia/Manila';
        $hourlyRate = 70.00;
        $dailyMaximumMinutes = 420;

        // Monday to Saturday are working days. Sunday is the rest day.
        $workDays = [1, 2, 3, 4, 5, 6];

        $basePay = 0.0;
        $otherDeductions = 0.0;
        $workedMinutes = 0;
        $lateMinutes = 0;
        $absentDays = 0;
        $payableDays = 0;
        $dailyRecords = [];

        $now = Carbon::now($timezone)->startOfDay();

        for (
            $date = $start->copy()->timezone($timezone)->startOfDay();
            $date->lte($end->copy()->timezone($timezone)->startOfDay());
            $date->addDay()
        ) {
            $dayKey = $date->toDateString();

            // Sunday is not a scheduled workday.
            if (!in_array($date->dayOfWeekIso, $workDays, true)) {
                continue;
            }

            $dayLogs = $logsByDate[$dayKey] ?? [];
            $isExempt = in_array($dayKey, $exemptDates, true);
            $isUpcoming = $date->gt($now);

            $firstCheckIn = null;
            $lastCheckOut = null;
            $intervals = [];

            foreach ($dayLogs as $log) {
                if (!$log instanceof AttendanceLog) {
                    continue;
                }

                // Incomplete/open sessions are not counted as worked time.
                if (!$log->checked_in_at || !$log->checked_out_at) {
                    continue;
                }

                $checkIn = Carbon::parse($log->checked_in_at)->timezone($timezone);
                $checkOut = Carbon::parse($log->checked_out_at)->timezone($timezone);

                if ($checkOut->lte($checkIn)) {
                    continue;
                }

                if ($firstCheckIn === null || $checkIn->lt($firstCheckIn)) {
                    $firstCheckIn = $checkIn->copy();
                }

                if ($lastCheckOut === null || $checkOut->gt($lastCheckOut)) {
                    $lastCheckOut = $checkOut->copy();
                }

                // Only these two periods are paid.
                $paidBlocks = [
                    [
                        Carbon::parse($dayKey . ' 08:00:00', $timezone),
                        Carbon::parse($dayKey . ' 11:00:00', $timezone),
                    ],
                    [
                        Carbon::parse($dayKey . ' 13:00:00', $timezone),
                        Carbon::parse($dayKey . ' 17:00:00', $timezone),
                    ],
                ];

                foreach ($paidBlocks as [$blockStart, $blockEnd]) {
                    $effectiveStart = $checkIn->greaterThan($blockStart)
                        ? $checkIn->copy()
                        : $blockStart->copy();

                    $effectiveEnd = $checkOut->lessThan($blockEnd)
                        ? $checkOut->copy()
                        : $blockEnd->copy();

                    if ($effectiveEnd->gt($effectiveStart)) {
                        $intervals[] = [
                            $effectiveStart->timestamp,
                            $effectiveEnd->timestamp,
                        ];
                    }
                }
            }

            // Merge overlapping intervals so time is never counted twice.
            usort($intervals, fn ($a, $b) => $a[0] <=> $b[0]);

            $mergedIntervals = [];

            foreach ($intervals as $interval) {
                $lastIndex = count($mergedIntervals) - 1;

                if (
                    $lastIndex >= 0 &&
                    $interval[0] <= $mergedIntervals[$lastIndex][1]
                ) {
                    $mergedIntervals[$lastIndex][1] = max(
                        $mergedIntervals[$lastIndex][1],
                        $interval[1]
                    );
                } else {
                    $mergedIntervals[] = $interval;
                }
            }

            $totalSeconds = 0;

            foreach ($mergedIntervals as [$intervalStart, $intervalEnd]) {
                $totalSeconds += max(0, $intervalEnd - $intervalStart);
            }

            $dayWorkedMinutes = min(
                $dailyMaximumMinutes,
                intdiv($totalSeconds, 60)
            );

            // Late arrival is measured against 8:00 AM.
            // Afternoon-only attendance is not treated as a morning late arrival.
            $dayLateMinutes = 0;

            if ($firstCheckIn !== null) {
                $morningStart = Carbon::parse(
                    $dayKey . ' 08:00:00',
                    $timezone
                );

                $morningEnd = Carbon::parse(
                    $dayKey . ' 11:00:00',
                    $timezone
                );

                if (
                    $firstCheckIn->gt($morningStart) &&
                    $firstCheckIn->lt($morningEnd)
                ) {
                    $dayLateMinutes = intdiv(
                        $firstCheckIn->timestamp - $morningStart->timestamp,
                        60
                    );
                }
            }

            $hasAttendance = $dayWorkedMinutes > 0;

            if ($hasAttendance) {
                $payableDays++;
                $workedMinutes += $dayWorkedMinutes;
                $lateMinutes += $dayLateMinutes;

                // Actual paid minutes × ₱70/hour.
                // Late arrivals and early departures are already reflected
                // in actual worked minutes, so no duplicate late deduction.
                $basePay += ($dayWorkedMinutes / 60) * $hourlyRate;
            } elseif (!$isExempt && !$isUpcoming) {
                $absentDays++;
            }
            $status = $hasAttendance
                ? 'present'
                : ($isExempt
                    ? 'excused'
                    : ($isUpcoming ? 'upcoming' : 'absence_suggested'));

            $dailyRecords[] = [
                'date' => $dayKey,
                'status' => $status,
                'check_in' => $firstCheckIn?->format('Y-m-d H:i:s'),
                'check_out' => $lastCheckOut?->format('Y-m-d H:i:s'),
                'worked_minutes' => $dayWorkedMinutes,
                'late_minutes' => $dayLateMinutes,
                'overtime_minutes' => 0,
                'exempt' => $isExempt,
            ];
        }

        $basePay = round($basePay, 2);
        $otherDeductions = 0.00;

        return [
            'monthly_salary' => round((float) $worker->base_salary, 2),
            'base_pay' => $basePay,
            'overtime_pay' => 0.00,
            'absence_deduction' => 0.00,
            'late_deduction' => 0.00,
            'other_deductions' => $otherDeductions,
            'net_pay' => round(max(0, $basePay - $otherDeductions), 2),
            'worked_minutes' => $workedMinutes,
            'overtime_minutes' => 0,
            'late_minutes' => $lateMinutes,
            'absent_days' => $absentDays,
            'payable_days' => $payableDays,
            'daily_records' => $dailyRecords,
        ];
    }

    /**
     * Count scheduled workdays in the month.
     *
     * @param list<int> $workDays
     */
    private function scheduledDaysInMonth(Carbon $date, array $workDays): int
    {
        $days = 0;
        $monthStart = $date->copy()->startOfMonth();
        $monthEnd = $date->copy()->endOfMonth();

        for (
            $day = $monthStart;
            $day->lte($monthEnd);
            $day->addDay()
        ) {
            if (in_array($day->dayOfWeekIso, $workDays, true)) {
                $days++;
            }
        }

        return $days;
    }
}
