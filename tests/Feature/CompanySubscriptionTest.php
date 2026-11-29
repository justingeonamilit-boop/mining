<?php

use App\Models\Organization;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Models\Worker;
use Database\Seeders\SuperAdminSeeder;

test('companies can subscribe online and receive admin credentials', function () {
    $plan = SubscriptionPlan::factory()->create([
        'name' => 'Starter',
        'is_active' => true,
    ]);

    $response = $this->postJson('/subscribe', [
        'name' => 'Blue Ridge Contractors',
        'contact_email' => 'admin@blueridge.test',
        'subscription_plan_id' => $plan->id,
    ]);

    $response
        ->assertCreated()
        ->assertJsonPath('organization.name', 'Blue Ridge Contractors')
        ->assertJsonPath('organization.payment_status', 'pending')
        ->assertJsonPath('organization.subscription_status', 'trial')
        ->assertJsonPath('administrator.employee_id', 'BLUE-ADMIN')
        ->assertJsonPath('administrator.password', 'BLUE-ADMIN123');

    $this->assertDatabaseHas('organizations', [
        'name' => 'Blue Ridge Contractors',
        'subscription_plan_id' => $plan->id,
        'payment_status' => 'pending',
    ]);
    $this->assertDatabaseHas('users', [
        'employee_id' => 'BLUE-ADMIN',
        'role' => 'admin',
    ]);
});

test('subscription plans endpoint only exposes active plans', function () {
    $activePlan = SubscriptionPlan::factory()->create(['name' => 'Active Plan', 'is_active' => true]);
    SubscriptionPlan::factory()->create(['name' => 'Hidden Plan', 'is_active' => false]);

    $this->getJson('/subscribe/plans')
        ->assertOk()
        ->assertJsonCount(1, 'plans')
        ->assertJsonPath('plans.0.id', $activePlan->id);
});

test('super admins can enter and exit a contractor admin workspace', function () {
    $superAdmin = User::factory()->create(['role' => 'super_admin']);
    $organization = Organization::factory()->create(['slug' => 'blue-ridge-contractors']);
    Worker::factory()->create([
        'organization_id' => $organization->id,
        'employee_id' => 'BLUE-EMP001',
    ]);

    $this->actingAs($superAdmin)
        ->post("/super-admin/organizations/{$organization->id}/enter")
        ->assertRedirect('/organizations/blue-ridge-contractors/admin');

    $this->assertSame($organization->id, session('super_admin_active_organization_id'));

    $this->actingAs($superAdmin)
        ->get('/organizations/blue-ridge-contractors/admin')
        ->assertOk()
        ->assertSee('window.superAdminCompanyAccess = true', false);

    $this->actingAs($superAdmin)
        ->getJson('/api/admin/workers')
        ->assertOk()
        ->assertJsonCount(1)
        ->assertJsonPath('0.employee_id', 'BLUE-EMP001');

    $this->actingAs($superAdmin)
        ->post('/super-admin/organizations/exit')
        ->assertRedirect('/super-admin/dashboard');

    $this->assertNull(session('super_admin_active_organization_id'));
});

test('the super admin seed creates a subscription administrator account', function () {
    $this->seed(SuperAdminSeeder::class);

    $this->assertDatabaseHas('users', [
        'employee_id' => 'SUBADMIN',
        'name' => 'Super Admin',
        'role' => 'super_admin',
    ]);
});

test('new super admin uses the super admin login type', function () {
    User::factory()->create([
        'employee_id' => 'SUBADMIN',
        'role' => 'super_admin',
    ]);

    $this->post('/login', [
        'employee_id' => 'SUBADMIN',
        'password' => 'password',
        'intended_role' => 'super_admin',
    ])->assertRedirect('/super-admin/dashboard');

    $this->assertAuthenticated();
});

test('new super admin cannot use the company login type', function () {
    User::factory()->create([
        'employee_id' => 'SUBADMIN',
        'role' => 'super_admin',
    ]);

    $this->post('/login', [
        'employee_id' => 'SUBADMIN',
        'password' => 'password',
        'intended_role' => 'company',
    ])->assertSessionHasErrors('employee_id');

    $this->assertGuest();
});

test('new super admin dashboard uses the super admin route', function () {
    $subscriptionAdmin = User::factory()->create([
        'employee_id' => 'SUBADMIN',
        'role' => 'super_admin',
    ]);

    $this->actingAs($subscriptionAdmin)
        ->get('/super-admin/dashboard')
        ->assertOk()
        ->assertSee('window.laravelUser', false);

    $this->actingAs($subscriptionAdmin)
        ->get('/subscription-admin/dashboard')
        ->assertRedirect('/super-admin/dashboard');
});

test('previous super admin now uses the company dashboard route', function () {
    $companyAdmin = User::factory()->create([
        'employee_id' => 'SUPERADMIN',
        'role' => 'super_admin',
    ]);

    $this->actingAs($companyAdmin)
        ->get('/company/dashboard')
        ->assertOk();

    $this->actingAs($companyAdmin)
        ->get('/super-admin/dashboard')
        ->assertRedirect('/super-admin/dashboard');
});
