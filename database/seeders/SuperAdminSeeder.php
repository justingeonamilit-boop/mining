<?php

namespace Database\Seeders;

use App\Models\Organization;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Models\Worker;
use App\OrganizationSystemProvisioner;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class SuperAdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $starterPlan = SubscriptionPlan::query()->firstOrCreate(
            ['name' => 'Starter'],
            [
                'billing_interval' => 'monthly',
                'price' => 1499,
                'user_limit' => 25,
                'is_active' => true,
                'description' => 'Core workforce, attendance, and compliance tools for NGMA.',
            ],
        );

        $organization = Organization::query()->firstOrCreate(
            ['slug' => 'julz-gold-ore-mining'],
            [
                'name' => 'NGMA',
                'contact_email' => 'admin@example.com',
                'status' => 'active',
                'subscription_plan_id' => $starterPlan->id,
                'subscription_status' => 'active',
                'payment_status' => 'paid',
                'subscription_renews_at' => now()->addMonth(),
            ],
        );

        $organization->update([
            'name' => 'NGMA',
            'is_company' => true,
            'subscription_plan_id' => $starterPlan->id,
            'status' => 'active',
            'subscription_status' => 'active',
            'payment_status' => 'paid',
        ]);

        $this->seedContractors($starterPlan);

        $userAssignments = ['organization_id' => $organization->id];
        if (Schema::hasColumn('users', 'active_organization_id')) {
            $userAssignments['active_organization_id'] = $organization->id;
        }

        User::query()
            ->whereIn('role', ['admin', 'user'])
            ->whereNull('organization_id')
            ->update($userAssignments);

        User::query()->firstOrCreate(
            ['employee_id' => 'SUPERADMIN'],
            [
                'name' => 'Company',
                'email' => 'superadmin@example.com',
                'password' => Hash::make('admin123'),
                'role' => 'super_admin',
            ],
        );

        User::query()->firstOrCreate(
            ['employee_id' => 'SUBADMIN'],
            [
                'name' => 'Super Admin',
                'email' => 'subscriptions@example.com',
                'password' => Hash::make('admin123'),
                'role' => 'super_admin',
            ],
        );
    }

    private function seedContractors(SubscriptionPlan $starterPlan): void
    {
        $contractors = [
            [
                'name' => "Jul'z Gold Ore Mining",
                'slug' => 'julz-gold-ore-mining-contractors',
                'contact_email' => 'julz@ngma.test',
            ],
            [
                'name' => 'Chris Gold Ore Mining',
                'slug' => 'chris-gold-ore-mining',
                'contact_email' => 'chris@ngma.test',
            ],
            [
                'name' => 'Tels Gold Ore Mining',
                'slug' => 'tels-gold-ore-mining',
                'contact_email' => 'tels@ngma.test',
            ],
        ];

        foreach ($contractors as $contractor) {
            $organization = Organization::query()->updateOrCreate(
                ['slug' => $contractor['slug']],
                [
                    ...$contractor,
                    'is_company' => false,
                    'status' => 'active',
                    'subscription_plan_id' => $starterPlan->id,
                    'subscription_status' => 'active',
                    'payment_status' => 'paid',
                    'subscription_renews_at' => now()->addMonth(),
                ],
            );

            if (! Worker::query()->withoutGlobalScopes()->where('organization_id', $organization->id)->exists()) {
                app(OrganizationSystemProvisioner::class)->provision($organization);
            }
        }
    }
}
