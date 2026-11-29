<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\LoginRequest;
use App\Models\User;
use App\Models\Worker;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends Controller
{
    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::query()
            ->where('employee_id', $request->validated('employee_id'))
            ->first();

        if (! $user || ! Hash::check((string) $request->validated('password'), (string) $user->password)) {
            throw ValidationException::withMessages([
                'employee_id' => trans('auth.failed'),
            ]);
        }

        $token = $user->createToken(
            $request->validated('device_name') ?: 'react-native'
        )->plainTextToken;

        return response()->json([
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => $this->userPayload($user),
            'worker' => $this->workerPayload($user),
        ]);
    }

    public function user(Request $request): JsonResponse
    {
        return response()->json([
            'user' => $this->userPayload($request->user()),
            'worker' => $this->workerPayload($request->user()),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();

        if ($plainTextToken = $request->bearerToken()) {
            PersonalAccessToken::findToken($plainTextToken)?->delete();
        }

        return response()->json([
            'message' => 'Logged out successfully.',
        ]);
    }

    /**
     * @return array{id:int, name:string, email:string|null, employee_id:string|null, role:string|null}
     */
    private function userPayload(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'employee_id' => $user->employee_id,
            'role' => $user->role,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function workerPayload(User $user): ?array
    {
        if (! $user->employee_id) {
            return null;
        }

        $worker = Worker::query()
            ->where('employee_id', $user->employee_id)
            ->first();

        if (! $worker) {
            return null;
        }

        return [
            'employee_id' => $worker->employee_id,
            'name' => $worker->name,
            'department' => $worker->department,
            'location' => $worker->location,
            'status' => $worker->status,
            'base_salary' => (float) $worker->base_salary,
            'deductions' => (float) $worker->deductions,
            'created_at' => $worker->created_at?->toIso8601String(),
            'updated_at' => $worker->updated_at?->toIso8601String(),
            'birthdate' => $worker->birthdate?->toDateString(),
        ];
    }
}
