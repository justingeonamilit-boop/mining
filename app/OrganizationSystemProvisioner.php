<?php

namespace App;

use App\Models\Organization;
use App\Models\PayrollSetting;
use App\Models\User;
use App\Support\OrganizationEmployeeIds;
use App\Support\PlatformRoutes;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class OrganizationSystemProvisioner
{
    /**
     * @return array{employee_id: string, password: string}
     */
    public function provision(Organization $organization): array
    {
        $credentials = $this->provisionAdministrator($organization);
        $this->provisionTenantTemplate($organization);

        return $credentials;
    }

    /**
     * @return array{employee_id: string, password: string}
     */
    private function provisionAdministrator(Organization $organization): array
    {
        $adminEmployeeId = OrganizationEmployeeIds::administratorIdForSlug($organization->slug);
        $temporaryPassword = OrganizationEmployeeIds::administratorPasswordForSlug($organization->slug);

        User::query()->updateOrCreate(
            ['employee_id' => $adminEmployeeId],
            [
                'organization_id' => $organization->id,
                'name' => $organization->name.' Administrator',
                'email' => $this->organizationEmail($organization->contact_email, $organization->slug),
                'password' => Hash::make($temporaryPassword),
                'role' => 'admin',
                'email_verified_at' => now(),
                'remember_token' => Str::random(60),
            ],
        );

        return ['employee_id' => $adminEmployeeId, 'password' => $temporaryPassword];
    }

    private function provisionTenantTemplate(Organization $organization): void
    {
        $templateOrganization = Organization::query()
            ->where('slug', PlatformRoutes::defaultOrganizationSlug())
            ->first();

        $this->provisionPayrollSettings($organization, $templateOrganization);
    }

    private function provisionPayrollSettings(Organization $organization, ?Organization $templateOrganization): void
    {
        $templateSettings = $templateOrganization
            ? PayrollSetting::query()
                ->withoutGlobalScopes()
                ->where('organization_id', $templateOrganization->id)
                ->first()
            : null;

        PayrollSetting::query()->updateOrCreate(
            ['organization_id' => $organization->id],
            [
                'payday' => $templateSettings?->payday ?? 15,
                'tax_rate' => $templateSettings?->tax_rate ?? 8.5,
                'sss_rate' => $templateSettings?->sss_rate ?? 4.5,
                'philhealth_rate' => $templateSettings?->philhealth_rate ?? 3,
                'pagibig_rate' => $templateSettings?->pagibig_rate ?? 2,
                'overtime_rate' => $templateSettings?->overtime_rate ?? 1.5,
                'working_hours_per_day' => $templateSettings?->working_hours_per_day ?? 9,
                'working_days_per_week' => $templateSettings?->working_days_per_week ?? 6,
            ],
        );
    }

    private function provisionWorkforce(Organization $organization, ?Organization $templateOrganization): void
    {
        $employeePrefix = OrganizationEmployeeIds::prefixForSlug($organization->slug);
        $templateWorkers = $this->templateWorkers($templateOrganization);

        foreach ($templateWorkers as $templateWorker) {
            $employeeId = $this->mapTemplateEmployeeId((string) $templateWorker['employee_id'], $employeePrefix);

            $worker = Worker::query()->updateOrCreate(
                ['employee_id' => $employeeId],
                [
                    'organization_id' => $organization->id,
                    'name' => (string) $templateWorker['name'],
                    'department' => (string) $templateWorker['department'],
                    'location' => (string) $templateWorker['location'],
                    'status' => (string) ($templateWorker['status'] ?? 'active'),
                    'base_salary' => (float) $templateWorker['base_salary'],
                    'deductions' => (float) $templateWorker['deductions'],
                ],
            );

            $this->syncUserForWorker($worker);
        }
    }

    /**
     * @return list<array{employee_id: string, name: string, department: string, location: string, status: string, base_salary: float, deductions: float}>
     */
    private function templateWorkers(?Organization $templateOrganization): array
    {
        if ($templateOrganization) {
            $workers = Worker::query()
                ->withoutGlobalScopes()
                ->where('organization_id', $templateOrganization->id)
                ->where('employee_id', 'like', 'EMP%')
                ->orderBy('employee_id')
                ->get(['employee_id', 'name', 'department', 'location', 'status', 'base_salary', 'deductions']);

            if ($workers->isNotEmpty()) {
                return $workers->map(fn (Worker $worker): array => [
                    'employee_id' => (string) $worker->employee_id,
                    'name' => (string) $worker->name,
                    'department' => (string) $worker->department,
                    'location' => (string) $worker->location,
                    'status' => (string) $worker->status,
                    'base_salary' => (float) $worker->base_salary,
                    'deductions' => (float) $worker->deductions,
                ])->all();
            }
        }

        return [
            [
                'employee_id' => 'EMP001',
                'name' => 'Justin Geo R. Namilit',
                'department' => 'Mining Operations',
                'location' => 'Pit A',
                'status' => 'active',
                'base_salary' => 25000.00,
                'deductions' => 2000.00,
            ],
            [
                'employee_id' => 'EMP002',
                'name' => 'Jhedelson Mosa',
                'department' => 'Ore Processing',
                'location' => 'Processing Plant',
                'status' => 'active',
                'base_salary' => 23000.00,
                'deductions' => 1800.00,
            ],
            [
                'employee_id' => 'EMP003',
                'name' => 'Sanger Santillana',
                'department' => 'Equipment Maintenance',
                'location' => 'Processing Plant',
                'status' => 'active',
                'base_salary' => 24000.00,
                'deductions' => 1900.00,
            ],
        ];
    }

    private function mapTemplateEmployeeId(string $templateEmployeeId, string $employeePrefix): string
    {
        if (preg_match('/^EMP(\d+)$/i', $templateEmployeeId, $matches) === 1) {
            return $employeePrefix.'EMP'.$matches[1];
        }

        return $employeePrefix.$templateEmployeeId;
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
        $localPart = preg_replace('/[^a-z0-9\.]/', '', (string) $localPart) ?: Str::lower($employeeId);

        return $localPart.'@example.com';
    }

    private function organizationEmail(?string $email, string $organizationSlug): string
    {
        $email = $email ?: 'admin@example.com';
        [$local, $domain] = array_pad(explode('@', $email, 2), 2, 'example.com');

        return Str::lower($local).'+'.Str::lower($organizationSlug).'@'.Str::lower($domain);
    }
}
