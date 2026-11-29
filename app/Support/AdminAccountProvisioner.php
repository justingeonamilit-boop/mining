<?php

namespace App\Support;

use App\Models\User;
use App\Models\Worker;
use Illuminate\Support\Str;

class AdminAccountProvisioner
{
    public function ensureDefaultAdminExists(): void
    {
        Worker::query()->firstOrCreate(
            ['employee_id' => 'admin'],
            [
                'name' => 'Admin User',
                'department' => 'Administration',
                'location' => 'Head Office',
                'status' => 'active',
                'base_salary' => 0,
                'deductions' => 0,
            ],
        );

        $user = User::query()->firstOrNew([
            'employee_id' => 'admin',
        ]);

        $user->fill([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'role' => 'admin',
            'email_verified_at' => $user->email_verified_at ?: now(),
        ]);

        if (! $user->exists) {
            $user->password = 'admin123';
            $user->remember_token = Str::random(60);
        }

        $user->save();
    }
}
