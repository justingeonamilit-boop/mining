<?php

namespace Database\Seeders;

use App\Models\Worker;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SampleAttendanceSeeder extends Seeder
{
    public function run(): void
    {
        $timezone = 'Asia/Manila';
        $organizationIds = [3, 4, 6];

        // Only remove records created by this sample seeder.
        DB::table('attendance_logs')
            ->whereIn('organization_id', $organizationIds)
            ->where('location', 'like', '[SAMPLE] %')
            ->whereBetween('checked_in_at', [
                Carbon::parse('2026-11-09', $timezone)->startOfDay()->utc(),
                Carbon::parse('2026-11-19', $timezone)->endOfDay()->utc(),
            ])
            ->delete();

        $workers = Worker::query()
            ->whereIn('organization_id', $organizationIds)
            ->where('status', 'active')
            ->orderBy('organization_id')
            ->orderBy('id')
            ->get();

        $dates = [];
        $date = Carbon::parse('2026-11-09', $timezone);

        while ($date->lte(Carbon::parse('2026-11-19', $timezone))) {
            // ISO weekday: Sunday = 7. Sundays are not working days.
            if ($date->dayOfWeekIso !== 7) {
                $dates[] = $date->copy();
            }

            $date->addDay();
        }

        $lateOptions = [0, 5, 10, 15, 20, 0, 0];
        $earlyOptions = [0, 0, 10, 15, 20, 30];

        foreach ($workers as $workerIndex => $worker) {
            foreach ($dates as $dayIndex => $workDate) {

                // Deterministic sample absences: different workers
                // have different absent days.
                if ((($workerIndex * 3) + $dayIndex) % 13 === 0) {
                    continue;
                }

                $lateMinutes = $lateOptions[
                    ($workerIndex + ($dayIndex * 2)) % count($lateOptions)
                ];

                $earlyMinutes = $earlyOptions[
                    (($workerIndex * 2) + $dayIndex) % count($earlyOptions)
                ];

                $morningIn = $workDate->copy()
                    ->setTime(8, 0)->addMinutes($lateMinutes);

                $morningOut = $workDate->copy()->setTime(11, 0);

                $afternoonIn = $workDate->copy()->setTime(13, 0);

                $afternoonOut = $workDate->copy()
                    ->setTime(17, 0)->subMinutes($earlyMinutes);

                $sessions = [
                    [$morningIn, $morningOut],
                    [$afternoonIn, $afternoonOut],
                ];

                foreach ($sessions as [$checkIn, $checkOut]) {
                    $minutes = $checkIn->diffInMinutes($checkOut);

                    DB::table('attendance_logs')->insert([
                        'organization_id' => $worker->organization_id,
                        'employee_id' => $worker->employee_id,
                        'worker_id' => $worker->id,
                        'name' => $worker->name,
                        'department' => $worker->department,
                        'location' => '[SAMPLE] ' . $worker->location,
                        'status' => 'checked-out',
                        'checked_in_at' => $checkIn->copy()->utc()->format('Y-m-d H:i:s'),
                        'checked_out_at' => $checkOut->copy()->utc()->format('Y-m-d H:i:s'),
                        'duration_minutes' => $minutes,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }
    }
}
