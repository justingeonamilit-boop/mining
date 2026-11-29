<?php

use App\Models\Organization;
use App\Models\User;
use App\Models\Worker;
use App\Support\OrganizationEmployeeIds;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Organization::query()->each(function (Organization $organization): void {
            $legacyPrefix = Str::upper(substr(str_replace('-', '', $organization->slug), 0, 6)).'-';
            $modernPrefix = OrganizationEmployeeIds::prefixForSlug($organization->slug);

            if ($legacyPrefix === '' || $legacyPrefix === $modernPrefix) {
                return;
            }

            $employeeIds = User::query()
                ->where('organization_id', $organization->id)
                ->where('employee_id', 'like', $legacyPrefix.'%')
                ->pluck('employee_id');

            foreach ($employeeIds as $employeeId) {
                $newEmployeeId = $modernPrefix.substr((string) $employeeId, strlen($legacyPrefix));

                if ($newEmployeeId === $employeeId) {
                    continue;
                }

                Worker::query()
                    ->withoutGlobalScopes()
                    ->where('organization_id', $organization->id)
                    ->where('employee_id', $employeeId)
                    ->update(['employee_id' => $newEmployeeId]);

                $user = User::query()
                    ->where('organization_id', $organization->id)
                    ->where('employee_id', $employeeId)
                    ->first();

                if (! $user) {
                    continue;
                }

                $user->employee_id = $newEmployeeId;

                if (str_ends_with($newEmployeeId, '-ADMIN')) {
                    $user->password = Hash::make(
                        OrganizationEmployeeIds::administratorPasswordForSlug($organization->slug),
                    );
                }

                $user->save();
            }
        });
    }

    public function down(): void
    {
        //
    }
};
