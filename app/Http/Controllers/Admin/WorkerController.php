<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreWorkerRequest;
use App\Http\Requests\UpdateWorkerRequest;
use App\Models\User;
use App\Models\Worker;
use App\Support\OrganizationEmployeeIds;
use App\Support\TenantAccess;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class WorkerController extends Controller
{
    private function employeeIdPrefix(): string
    {
        return OrganizationEmployeeIds::prefixForSlug(TenantAccess::activeOrganizationFor(request())?->slug);
    }

    private function generateEmployeeId(): string
    {
        $prefix = $this->employeeIdPrefix();
        $organizationId = TenantAccess::organizationIdFor(request());

        $employeeIds = Worker::query()
            ->where('organization_id', $organizationId)
            ->lockForUpdate()
            ->pluck('employee_id');

        $highestSequence = $employeeIds
            ->map(function (string $employeeId) use ($prefix): int {
                $pattern = '/^'.preg_quote($prefix, '/').'EMP(\d+)$/i';

                if (preg_match($pattern, trim($employeeId), $matches) !== 1) {
                    return 0;
                }

                return (int) $matches[1];
            })
            ->max() ?? 0;

        return $prefix.'EMP'.str_pad((string) ($highestSequence + 1), 3, '0', STR_PAD_LEFT);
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

            // Keep letters/numbers only for password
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
        $localPart = preg_replace('/[^a-z0-9\.]/', '', (string) $localPart) ?: Str::lower($employeeId);

        return $localPart.'@example.com';
    }

    private function syncUserForWorker(Worker $worker): void
    {
        $employeeId = (string) $worker->employee_id;
        $lastName = $this->deriveLastName((string) $worker->name, $employeeId);
        $email = $this->deriveEmailFromName((string) $worker->name, $employeeId);
        $user = User::query()->firstOrNew([
            'employee_id' => $employeeId,
        ]);

        $emailOwner = User::query()
            ->where('email', $email)
            ->where('employee_id', '!=', $employeeId)
            ->first();

        if ($emailOwner) {
            $email = str_replace('@example.com', '+'.Str::lower($employeeId).'@example.com', $email);
        }

        $user->fill([
            'name' => $worker->name,
            'email' => $email,
            'password' => $lastName,
            'role' => $user->role ?: 'user',
            'organization_id' => $worker->organization_id,
            'email_verified_at' => $user->email_verified_at ?: now(),
        ]);

        if (! $user->exists) {
            $user->employee_id = $employeeId;
            $user->remember_token = Str::random(60);
        }

        $user->save();
    }

    public function index(): Collection
    {
        $organizationId = TenantAccess::organizationIdFor(request());

        return Worker::query()
            ->when($organizationId, fn ($query) => $query->where('organization_id', $organizationId))
            ->where('employee_id', 'not like', 'SUPER%') // Exclude Super Admin workers
            ->orderBy('id')
            ->get();
    }

    public function store(StoreWorkerRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $worker = DB::transaction(function () use ($validated): Worker {
            $worker = Worker::query()->create([
                ...$validated,
                'employee_id' => $this->generateEmployeeId(),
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
        $worker->loadMissing('user');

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
                'emergency_contact' => [
                    'name' => $worker->emergency_contact_name,
                    'relationship' => $worker->emergency_contact_relationship,
                    'phone' => $worker->emergency_contact_phone,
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

    public function update(UpdateWorkerRequest $request, Worker $worker): JsonResponse
    {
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

    public function destroy(Worker $worker): Response
    {
        DB::transaction(function () use ($worker): void {
            User::query()
                ->where('employee_id', $worker->employee_id)
                ->where('role', 'user')
                ->delete();

            $worker->delete();
        });

        return response()->noContent();
    }

    public function uploadProfilePicture(Request $request, Worker $worker): JsonResponse
    {
        $validated = $request->validate([
            'profile_picture' => ['required', 'image', 'max:5120'], // 5MB max
        ]);

        if ($worker->profile_picture) {
            Storage::disk('public')->delete($worker->profile_picture);
        }

        $path = $validated['profile_picture']->store('workers/profile-pictures', 'public');

        $worker->update([
            'profile_picture' => $path,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Profile picture uploaded successfully.',
            'profile_picture' => $path,
            'profile_picture_url' => Storage::disk('public')->temporaryUrl($path, now()->addHour()),
        ]);
    }

    public function removeProfilePicture(Worker $worker): JsonResponse
    {
        if ($worker->profile_picture) {
            Storage::disk('public')->delete($worker->profile_picture);
        }

        $worker->update([
            'profile_picture' => null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Profile picture removed successfully.',
            'profile_picture' => null,
        ]);
    }
}
