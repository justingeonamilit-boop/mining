<?php

namespace App\Support;

use App\Models\AttendanceLog;
use Carbon\Carbon;

class ComplianceIssueDetector
{
    /**
     * @return array<int, array<string, string>>
     */
    public function forLog(AttendanceLog $log, ?Carbon $now = null): array
    {
        if (! $log->checked_in_at) {
            return [];
        }

        $checkIn = $log->checked_in_at->copy();
        $now ??= Carbon::now();

        $morningStart = $checkIn->copy()->setTime(7, 0);
        $morningEnd = $checkIn->copy()->setTime(11, 0);
        $afternoonStart = $checkIn->copy()->setTime(13, 0);
        $afternoonEnd = $checkIn->copy()->setTime(17, 0);

        $shiftLabel = null;
        $shiftStart = null;
        $shiftEnd = null;

        if ($checkIn->betweenIncluded($morningStart, $morningEnd)) {
            $shiftLabel = 'Morning';
            $shiftStart = $morningStart;
            $shiftEnd = $morningEnd;
        } elseif ($checkIn->betweenIncluded($afternoonStart, $afternoonEnd)) {
            $shiftLabel = 'Afternoon';
            $shiftStart = $afternoonStart;
            $shiftEnd = $afternoonEnd;
        }

        if (! $shiftLabel || ! $shiftStart || ! $shiftEnd) {
            return [[
                'id' => "{$log->employee_id}-{$checkIn->toISOString()}-outside-work-hours",
                'employee_id' => $log->employee_id,
                'employee_name' => $log->name ?: '-',
                'type' => 'Outside Work Hours',
                'description' => 'Check-in recorded outside work hours. Allowed windows are 7:00 AM-11:00 AM and 1:00 PM-5:00 PM.',
                'status' => 'Critical',
                'date' => $checkIn->format('M j, Y'),
            ]];
        }

        $issues = [];
        $lateMinutes = max(0, (int) $shiftStart->diffInMinutes($checkIn, false));

        if ($lateMinutes > 0) {
            $issues[] = [
                'id' => "{$log->employee_id}-{$checkIn->toISOString()}-late",
                'employee_id' => $log->employee_id,
                'employee_name' => $log->name ?: '-',
                'type' => 'Late Arrival',
                'description' => "{$shiftLabel} shift: arrived {$lateMinutes} minute".($lateMinutes === 1 ? '' : 's').' late. Work hours are 7:00 AM-11:00 AM and 1:00 PM-5:00 PM.',
                'status' => $lateMinutes >= 60 ? 'Critical' : 'Warning',
                'date' => $checkIn->format('M j, Y'),
            ];
        }

        if (! $log->checked_out_at && $now->greaterThan($shiftEnd)) {
            $issues[] = [
                'id' => "{$log->employee_id}-{$checkIn->toISOString()}-unclocked-exit",
                'employee_id' => $log->employee_id,
                'employee_name' => $log->name ?: '-',
                'type' => 'Unclocked Exit',
                'description' => "{$shiftLabel} shift appears incomplete. No check-out logged before shift end.",
                'status' => 'Warning',
                'date' => $checkIn->format('M j, Y'),
            ];
        }

        if ($log->checked_out_at && $log->checked_out_at->lessThan($checkIn)) {
            $issues[] = [
                'id' => "{$log->employee_id}-{$checkIn->toISOString()}-time-sequence-error",
                'employee_id' => $log->employee_id,
                'employee_name' => $log->name ?: '-',
                'type' => 'System Errors',
                'description' => 'Check-out time occurs earlier than check-in time.',
                'status' => 'Critical',
                'date' => $checkIn->format('M j, Y'),
            ];

            return $issues;
        }

        if ($log->checked_out_at) {
            $sessionMinutes = (int) $checkIn->diffInMinutes($log->checked_out_at);

            if ($sessionMinutes > 300) {
                $issues[] = [
                    'id' => "{$log->employee_id}-{$checkIn->toISOString()}-extended-break",
                    'employee_id' => $log->employee_id,
                    'employee_name' => $log->name ?: '-',
                    'type' => 'Extended Breaks',
                    'description' => "Session length {$sessionMinutes} minutes exceeded expected shift duration.",
                    'status' => 'Info',
                    'date' => $checkIn->format('M j, Y'),
                ];
            }
        }

        return $issues;
    }
}
