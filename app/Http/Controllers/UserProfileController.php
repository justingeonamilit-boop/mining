<?php

namespace App\Http\Controllers;

use App\Models\Worker;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class UserProfileController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user || ! $user->employee_id) {
            return response()->json([
                'message' => 'Unauthorized.',
            ], 401);
        }

        $worker = Worker::query()
            ->with('user')
            ->where('employee_id', $user->employee_id)
            ->first();

        if (! $worker) {
            return response()->json([
                'message' => 'Employee profile not found.',
            ], 404);
        }

        return response()->json([
            ...$worker->toArray(),
            'net_salary' => (float) $worker->base_salary - (float) $worker->deductions,
            'profile' => [
                'employment' => [
                    'employee_id' => $worker->employee_id,
                    'department' => $worker->department,
                    'location' => $worker->location,
                    'status' => $worker->status,
                    'joined_at' => $this->formatDate($worker->created_at),
                    'last_updated_at' => $this->formatDate($worker->updated_at),
                ],
                'compensation' => [
                    'base_salary' => (float) $worker->base_salary,
                    'deductions' => (float) $worker->deductions,
                    'net_salary' => (float) $worker->base_salary - (float) $worker->deductions,
                ],
                'account' => [
                    'email' => $worker->user?->email,
                    'role' => $worker->user?->role,
                    'birthdate' => $this->formatDateOnly($worker->birthdate),
                    'email_verified_at' => $this->formatDate($worker->user?->email_verified_at),
                ],
            ],
        ]);
    }

    private function formatDate(mixed $value): ?string
    {
        if (! $value instanceof Carbon) {
            return null;
        }

        return $value->toIso8601String();
    }

    private function formatDateOnly(mixed $value): ?string
    {
        if (! $value instanceof Carbon) {
            return null;
        }

        return $value->toDateString();
    }
}
