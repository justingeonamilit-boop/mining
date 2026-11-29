<?php

namespace Database\Seeders;

use App\Models\Organization;
use App\Models\SubscriptionPlan;
use App\Models\SystemActivity;
use App\Models\User;
use App\Models\Worker;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        SystemActivity::query()->delete();
        User::query()->delete();
        Worker::truncate();

        $starterPlan = SubscriptionPlan::query()->firstOrCreate(
            ['name' => 'Starter'],
            [
                'billing_interval' => 'monthly',
                'price' => 1499,
                'user_limit' => 25,
                'is_active' => true,
                'description' => 'Core attendance and workforce tools for a single organization.',
            ],
        );

        $organization = Organization::query()->firstOrCreate(
            ['slug' => 'julz-gold-ore-mining'],
            [
                'name' => 'NGMA',
                'is_company' => true,
                'contact_email' => 'admin@example.com',
                'status' => 'active',
                'subscription_plan_id' => $starterPlan->id,
                'subscription_status' => 'active',
                'payment_status' => 'paid',
                'subscription_renews_at' => now()->addMonth(),
            ],
        );

        User::factory()->create([
            'name' => 'Company',
            'email' => 'superadmin@example.com',
            'password' => Hash::make('admin123'),
            'employee_id' => 'SUPERADMIN',
            'role' => 'super_admin',
        ]);

        User::factory()->create([
            'name' => 'Super Admin',
            'email' => 'subscriptions@example.com',
            'password' => Hash::make('admin123'),
            'employee_id' => 'SUBADMIN',
            'role' => 'super_admin',
        ]);

        // Create admin worker
        Worker::create([
            'employee_id' => 'ADMIN',
            'name' => 'Admin User',
            'department' => 'Administration',
            'location' => 'Head Office',
            'status' => 'active',
            'base_salary' => 0,
            'deductions' => 0,
        ]);

        // Create a default admin user
        User::factory()->create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => Hash::make('admin123'),
            'employee_id' => 'ADMIN',
            'role' => 'admin',
            'organization_id' => $organization->id,
        ]);

        // Create a default regular user
        User::factory()->create([
            'name' => 'Regular User',
            'email' => 'user@example.com',
            'employee_id' => 'USR001',
            'role' => 'user',
            'organization_id' => $organization->id,
        ]);

        // Call the WorkersTableSeeder to create the initial 3 workers
        $this->call(WorkersTableSeeder::class);

        // Create users for each worker
        $workers = Worker::all();
        foreach ($workers as $worker) {
            if (User::where('employee_id', $worker->employee_id)->exists()) {
                continue;
            }

            $nameParts = explode(' ', $worker->name);
            $lastName = end($nameParts);
            User::factory()->create([
                'name' => $worker->name,
                'email' => strtolower(str_replace(' ', '.', $worker->name)).'@example.com',
                'password' => Hash::make($lastName),
                'employee_id' => $worker->employee_id,
                'role' => 'user',
                'organization_id' => $organization->id,
            ]);
        }
    }
}
