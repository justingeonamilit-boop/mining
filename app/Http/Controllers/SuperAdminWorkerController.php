<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreWorkerRequest;
use App\Http\Requests\UpdateWorkerRequest;
use App\Models\User;
use App\Models\Worker;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SuperAdminWorkerController extends Controller
{
    private function generateEmployeeId(): string
    {
        $employeeIds = Worker::query()
            ->where('employee_id', 'like', 'SUPER%') // Super admin workers only
            ->lockForUpdate()
            ->pluck('employee_id');

        $highestSequence = $employeeIds
            ->map(function (string $employeeId): int {
                $pattern = '/^SUPER(\d+)$/i';

                if (preg_match($pattern, trim($employeeId), $matches) !== 1) {
                    return 0;
                }

                return (int) $matches[1];
            })
            ->max() ?? 0;

        return 'SUPER'.str_pad((string) ($highestSequence + 1), 3, '0', STR_PAD_LEFT);
    }

    private function deriveLastName(string $fullName, string $fallback): string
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

    private function deriveEmailFromName(string $fullName, string $employeeId): string
    {
        $localPart = Str::lower(str_replace(' ', '.', trim($fullName)));
        $localPart = preg_replace('/[^a-z0-9\.]/', (string) $localPart) ?: Str::lower($employeeId);

        return $localPart.'@super-admin.local';
    }

    private function syncUserForWorker(Worker $worker): void
    {
        $employeeId = (string) $worker->employee_id;
        $lastName = $this->deriveLastName((string) $worker->name, $employeeId);
        $user = User::query()->firstOrNew([
            'employee_id' => $employeeId,
        ]);

        $user->fill([
            'name' => $worker->name,
            'email' => $employeeId, // Use employee ID as email for Fortify login
            'password' => Hash::make($lastName), // Use last name as password
            'role' => 'user',
            'organization_id' => 1, // Super admin organization
            'email_verified_at' => $user->email_verified_at ?: now(),
        ]);

        if (! $user->exists) {
            $user->employee_id = $employeeId;
            $user->remember_token = Str::random(60);
        }

        $user->save();
    }

    public function index(): JsonResponse
    {
        $workers = Worker::query()
            ->where('employee_id', 'like', 'SUPER%') // Super admin workers only
            ->with('user', 'orgPosition')
            ->orderBy('id')
            ->get(['id', 'employee_id', 'name', 'department', 'position', 'title', 'location', 'birthdate', 'status', 'base_salary', 'deductions', 'profile_picture', 'emergency_contact_name', 'emergency_contact_relationship', 'emergency_contact_phone', 'created_at', 'updated_at', 'org_position_id']);

        $stats = [
            'total' => $workers->count(),
            'active' => $workers->where('status', 'active')->count(),
            'with_accounts' => $workers->whereNotNull('user')->count(),
        ];

        return response()->json([
            'workers' => $workers,
            'stats' => $stats,
        ]);
    }

    public function store(StoreWorkerRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $worker = DB::transaction(function () use ($validated): Worker {
            $worker = Worker::query()->create([
                ...$validated,
                'employee_id' => $this->generateEmployeeId(),
                'organization_id' => 1, // Super admin organization
                'status' => 'active',
                'base_salary' => 25000,
                'deductions' => 1500,
            ]);

            $this->syncUserForWorker($worker);

            return $worker;
        });

        return response()->json([
            'success' => true,
            'message' => 'Worker created successfully',
            'data' => $worker,
        ], 201);
    }

    public function show(Worker $worker): JsonResponse
    {
        if (! str_starts_with(strtoupper((string) $worker->employee_id), 'SUPER')) {
            return response()->json(['success' => false, 'message' => 'Worker not found'], 404);
        }

        $worker->loadMissing('user');

        return response()->json([
            ...$worker->toArray(),
            'net_salary' => (float) $worker->base_salary - (float) $worker->deductions,
            'user' => $worker->user ? [
                'id' => $worker->user->id,
                'name' => $worker->user->name,
                'email' => $worker->user->email,
                'role' => $worker->user->role,
                'email_verified_at' => $worker->user->email_verified_at,
            ] : null,
        ]);
    }

    public function update(UpdateWorkerRequest $request, Worker $worker): JsonResponse
    {
        if (! str_starts_with(strtoupper((string) $worker->employee_id), 'SUPER')) {
            return response()->json(['success' => false, 'message' => 'Worker not found'], 404);
        }

        $validated = $request->validated();

        $worker = DB::transaction(function () use ($worker, $validated): Worker {
            $worker->update($validated);
            $worker->refresh();

            $this->syncUserForWorker($worker);

            return $worker;
        });

        return response()->json([
            'success' => true,
            'message' => 'Worker updated successfully',
            'data' => $worker,
        ]);
    }

    public function destroy(Worker $worker): JsonResponse
    {
        if (! str_starts_with(strtoupper((string) $worker->employee_id), 'SUPER')) {
            return response()->json(['success' => false, 'message' => 'Worker not found'], 404);
        }

        DB::transaction(function () use ($worker): void {
            User::query()
                ->where('employee_id', $worker->employee_id)
                ->where('role', 'user')
                ->delete();

            $worker->delete();
        });

        return response()->noContent();
    }

    public function updateProfilePicture(Worker $worker): JsonResponse
    {
        if (! str_starts_with(strtoupper((string) $worker->employee_id), 'SUPER')) {
            return response()->json(['success' => false, 'message' => 'Worker not found'], 404);
        }

        $request = request();

        if ($request->hasFile('profile_picture')) {
            $file = $request->file('profile_picture');
            $path = $file->store('profile-pictures', 'public');
            $worker->profile_picture = $path;
            $worker->save();
        }

        return response()->json([
            'success' => true,
            'message' => 'Profile picture updated successfully',
            'data' => $worker,
        ]);
    }

    public function destroyProfilePicture(Worker $worker): JsonResponse
    {
        if (! str_starts_with(strtoupper((string) $worker->employee_id), 'SUPER')) {
            return response()->json(['success' => false, 'message' => 'Worker not found'], 404);
        }

        if ($worker->profile_picture) {
            Storage::disk('public')->delete($worker->profile_picture);
            $worker->profile_picture = null;
            $worker->save();
        }

        return response()->json([
            'success' => true,
            'message' => 'Profile picture removed successfully',
            'data' => $worker,
        ]);
    }

    public function updateEmergencyContact(Worker $worker, Request $request): JsonResponse
    {
        if (! str_starts_with(strtoupper((string) $worker->employee_id), 'SUPER')) {
            return response()->json(['success' => false, 'message' => 'Worker not found'], 404);
        }

        $validated = $request->validate([
            'emergency_contact_name' => ['nullable', 'string', 'max:255'],
            'emergency_contact_relationship' => ['nullable', 'string', 'max:255'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:20'],
        ]);

        $worker->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Emergency contact updated successfully',
            'data' => $worker,
        ]);
    }
}
