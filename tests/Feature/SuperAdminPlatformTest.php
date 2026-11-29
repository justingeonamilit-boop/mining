<?php

use App\Models\AttendanceLog;
use App\Models\Organization;
use App\Models\PayrollSetting;
use App\Models\SystemActivity;
use App\Models\SystemSetting;
use App\Models\User;
use App\Models\Worker;
use Database\Seeders\SuperAdminSeeder;

test('super admins can manage organizations and settings without subscription plans', function () {
    $superAdmin = User::factory()->create([
        'employee_id' => 'SUPER001',
        'role' => 'super_admin',
    ]);

    $organizationResponse = $this->actingAs($superAdmin)->postJson('/super-admin/organizations', [
        'name' => 'North Ridge Mining',
        'contact_email' => 'platform@northridge.test',
        'status' => 'active',
        'subscription_status' => 'active',
        'payment_status' => 'paid',
        'subscription_renews_at' => now()->addMonth()->toDateString(),
    ]);

    $organizationResponse
        ->assertCreated()
        ->assertJsonPath('organization.name', 'North Ridge Mining')
        ->assertJsonPath('administrator.employee_id', 'NORTH-ADMIN')
        ->assertJsonPath('administrator.password', 'NORTH-ADMIN123');

    $organization = Organization::query()->firstOrFail();

    $this->actingAs($superAdmin)
        ->putJson("/super-admin/organizations/{$organization->id}", [
            'name' => 'North Ridge Mining',
            'contact_email' => 'platform@northridge.test',
            'status' => 'suspended',
            'subscription_status' => 'past_due',
            'payment_status' => 'failed',
            'subscription_renews_at' => now()->toDateString(),
        ])
        ->assertOk()
        ->assertJsonPath('payment_status', 'failed');

    $this->actingAs($superAdmin)
        ->postJson('/super-admin/plans', [])
        ->assertNotFound();

    $this->actingAs($superAdmin)
        ->putJson('/super-admin/settings', [
            'platform_name' => 'QR Attendance Management',
            'support_email' => 'support@julz.test',
            'maintenance_mode' => false,
        ])
        ->assertOk()
        ->assertJsonPath('platform_name', 'QR Attendance Management');

    expect(SystemSetting::query()->where('key', 'support_email')->value('value'))->toBe('support@julz.test')
        ->and(SystemActivity::query()->count())->toBe(3);
});

test('super admin overview only lists NGMA as the company', function () {
    $superAdmin = User::factory()->create([
        'employee_id' => 'SUBADMIN',
        'role' => 'super_admin',
    ]);
    $ngma = Organization::factory()->create([
        'name' => 'NGMA',
        'slug' => 'julz-gold-ore-mining',
        'status' => 'active',
        'subscription_status' => 'active',
        'payment_status' => 'paid',
    ]);

    Organization::factory()->create([
        'name' => "Jul'z Gold Ore Mining",
        'slug' => 'julz-gold-ore-mining-contractors',
    ]);
    Organization::factory()->create([
        'name' => 'Chris Gold Ore Mining',
        'slug' => 'chris-gold-ore-mining',
    ]);
    Organization::factory()->create([
        'name' => 'Tels Gold Ore Mining',
        'slug' => 'tels-gold-ore-mining',
    ]);
    User::factory()->count(2)->create([
        'organization_id' => $ngma->id,
        'role' => 'user',
    ]);

    $this->actingAs($superAdmin)
        ->getJson('/super-admin/overview')
        ->assertOk()
        ->assertJsonCount(1, 'organizations')
        ->assertJsonPath('organizations.0.name', 'NGMA')
        ->assertJsonPath('organizations.0.slug', 'julz-gold-ore-mining')
        ->assertJsonPath('organizations.0.system_url', url('/company/dashboard'))
        ->assertJsonPath('organizations.0.users_count', 2)
        ->assertJsonPath('stats.organizations', 1)
        ->assertJsonPath('stats.platform_users', 2);
});

test('company overview lists contractors without the NGMA company record', function () {
    $companyAdmin = User::factory()->create([
        'employee_id' => 'SUPERADMIN',
        'role' => 'super_admin',
    ]);

    Organization::factory()->create([
        'name' => 'NGMA',
        'slug' => 'julz-gold-ore-mining',
    ]);
    Organization::factory()->create([
        'name' => "Jul'z Gold Ore Mining",
        'slug' => 'julz-gold-ore-mining-contractors',
    ]);
    Organization::factory()->create([
        'name' => 'Chris Gold Ore Mining',
        'slug' => 'chris-gold-ore-mining',
    ]);
    Organization::factory()->create([
        'name' => 'Tels Gold Ore Mining',
        'slug' => 'tels-gold-ore-mining',
    ]);

    $response = $this->actingAs($companyAdmin)
        ->getJson('/super-admin/overview?scope=contractors')
        ->assertOk()
        ->assertJsonCount(3, 'organizations')
        ->assertJsonFragment(['name' => "Jul'z Gold Ore Mining"])
        ->assertJsonFragment(['name' => 'Chris Gold Ore Mining'])
        ->assertJsonFragment(['name' => 'Tels Gold Ore Mining'])
        ->assertJsonPath('stats.organizations', 3);

    $contractorNames = collect($response->json('organizations'))->pluck('name');

    expect($contractorNames->contains('NGMA'))->toBeFalse();
});

test('the home route sends guests to the super admin console', function () {
    $this->get('/')
        ->assertRedirect('/super-admin/dashboard');
});

test('super admin platform endpoints reject ordinary users', function () {
    $user = User::factory()->create(['role' => 'user']);

    $this->actingAs($user)->getJson('/super-admin/overview')->assertForbidden();
    $this->get('/super-admin/dashboard')->assertRedirect('/super-admin/dashboard');
    $this->assertGuest();
});

test('creating an organization provisions an isolated copy of the julz template system', function () {
    $superAdmin = User::factory()->create(['role' => 'super_admin']);
    $sourceOrganization = Organization::factory()->create([
        'name' => "Jul'z Gold Ore Mining",
        'slug' => 'julz-gold-ore-mining',
    ]);
    Worker::factory()->create([
        'organization_id' => $sourceOrganization->id,
        'employee_id' => 'EMP001',
        'name' => 'Justin Geo R. Namilit',
    ]);
    Worker::factory()->create([
        'organization_id' => $sourceOrganization->id,
        'employee_id' => 'EMP002',
        'name' => 'Jhedelson Mosa',
    ]);
    PayrollSetting::query()->create([
        'organization_id' => $sourceOrganization->id,
        'payday' => 25,
        'tax_rate' => 8.5,
        'sss_rate' => 4.5,
        'philhealth_rate' => 3,
        'pagibig_rate' => 2,
        'overtime_rate' => 1.5,
        'working_hours_per_day' => 9,
        'working_days_per_week' => 6,
    ]);

    $response = $this->actingAs($superAdmin)->postJson('/super-admin/organizations', [
        'name' => 'Green Ridge Mining',
        'contact_email' => 'admin@greenridge.test',
        'status' => 'active',
        'subscription_status' => 'active',
        'payment_status' => 'paid',
        'subscription_renews_at' => now()->addMonth()->toDateString(),
    ]);

    $response->assertCreated()->assertJsonPath('organization.name', 'Green Ridge Mining');

    $organizationId = $response->json('organization.id');

    $this->assertDatabaseHas('payroll_settings', [
        'organization_id' => $organizationId,
        'payday' => 25,
    ]);
    $this->assertDatabaseHas('workers', [
        'organization_id' => $organizationId,
        'employee_id' => 'GREEN-EMP001',
        'name' => 'Justin Geo R. Namilit',
    ]);
    $this->assertDatabaseHas('workers', [
        'organization_id' => $organizationId,
        'employee_id' => 'GREEN-EMP002',
        'name' => 'Jhedelson Mosa',
    ]);
    $this->assertDatabaseHas('users', [
        'organization_id' => $organizationId,
        'employee_id' => 'GREEN-ADMIN',
        'role' => 'admin',
    ]);
    $this->assertDatabaseHas('users', [
        'organization_id' => $organizationId,
        'employee_id' => 'GREEN-EMP001',
        'role' => 'user',
    ]);
});

test('super admins can delete organizations and their tenant data', function () {
    $superAdmin = User::factory()->create(['role' => 'super_admin']);
    $organization = Organization::factory()->create(['name' => 'Delete Me Mining']);
    $worker = Worker::factory()->create([
        'organization_id' => $organization->id,
        'employee_id' => 'DEL-EMP001',
    ]);
    User::factory()->create([
        'organization_id' => $organization->id,
        'employee_id' => 'DEL-ADMIN',
        'role' => 'admin',
    ]);
    AttendanceLog::query()->create([
        'organization_id' => $organization->id,
        'worker_id' => $worker->id,
        'employee_id' => $worker->employee_id,
        'name' => $worker->name,
        'department' => $worker->department,
        'location' => $worker->location,
        'status' => 'checked_in',
        'checked_in_at' => now(),
    ]);
    PayrollSetting::query()->create([
        'organization_id' => $organization->id,
        'payday' => 25,
        'tax_rate' => 8.5,
        'sss_rate' => 4.5,
        'philhealth_rate' => 3,
        'pagibig_rate' => 2,
        'overtime_rate' => 1.5,
        'working_hours_per_day' => 8,
        'working_days_per_week' => 5,
    ]);

    $this->actingAs($superAdmin)
        ->deleteJson("/super-admin/organizations/{$organization->id}")
        ->assertNoContent();

    $this->assertDatabaseMissing('organizations', ['id' => $organization->id]);
    $this->assertDatabaseMissing('users', ['organization_id' => $organization->id]);
    $this->assertDatabaseMissing('workers', ['organization_id' => $organization->id]);
    $this->assertDatabaseMissing('attendance_logs', ['organization_id' => $organization->id]);
    $this->assertDatabaseMissing('payroll_settings', ['organization_id' => $organization->id]);
    $this->assertDatabaseHas('system_activities', [
        'event' => 'Organization deleted',
    ]);
});

test('super admins can clear system activity', function () {
    $superAdmin = User::factory()->create(['role' => 'super_admin']);
    SystemActivity::factory()->count(3)->create();

    $this->actingAs($superAdmin)
        ->deleteJson('/super-admin/activity')
        ->assertNoContent();

    expect(SystemActivity::query()->count())->toBe(0);
});

test('organization administrators only receive their organization system data', function () {
    $julzOrganization = Organization::factory()->create();
    $tenantOrganization = Organization::factory()->create();
    $tenantAdmin = User::factory()->create([
        'organization_id' => $tenantOrganization->id,
        'role' => 'admin',
    ]);
    Worker::factory()->create([
        'organization_id' => $julzOrganization->id,
        'employee_id' => 'JULZ-EMP001',
    ]);
    Worker::factory()->create([
        'organization_id' => $tenantOrganization->id,
        'employee_id' => 'TENANT-EMP001',
    ]);

    $this->actingAs($tenantAdmin)
        ->getJson('/api/admin/workers')
        ->assertOk()
        ->assertJsonCount(1)
        ->assertJsonPath('0.employee_id', 'TENANT-EMP001');
});

test('organization admin pages clear sessions from other tenants before showing login', function () {
    $telsOrganization = Organization::factory()->create([
        'name' => 'Tels Gold Ore Mining',
        'slug' => 'tels-gold-ore-mining',
    ]);
    $otherOrganization = Organization::factory()->create(['slug' => 'other-mining']);
    $otherAdmin = User::factory()->create([
        'organization_id' => $otherOrganization->id,
        'employee_id' => 'OTHER-ADMIN',
        'role' => 'admin',
    ]);

    $this->actingAs($otherAdmin)
        ->get('/organizations/tels-gold-ore-mining/admin')
        ->assertOk();

    $this->assertGuest();
});

test('organization links only allow users from that organization to sign in', function () {
    $organization = Organization::factory()->create(['slug' => 'green-ridge-mining']);
    $otherOrganization = Organization::factory()->create(['slug' => 'north-ridge-mining']);
    $administrator = User::factory()->create([
        'organization_id' => $organization->id,
        'employee_id' => 'GREEN-ADMIN',
        'role' => 'admin',
    ]);

    $this->post('/login', [
        'employee_id' => $administrator->employee_id,
        'password' => 'password',
        'intended_role' => 'admin',
        'organization_slug' => $organization->slug,
    ])->assertRedirect('/organizations/green-ridge-mining/admin');

    $this->postJson('/login', [
        'employee_id' => $administrator->employee_id,
        'password' => 'password',
        'intended_role' => 'admin',
        'organization_slug' => $otherOrganization->slug,
    ])->assertUnprocessable()->assertJsonValidationErrors('employee_id');
});

test('organization admin links render the admin dashboard stylesheet', function () {
    $organization = Organization::factory()->create(['slug' => 'styled-tenant']);

    $this->get('/organizations/styled-tenant/admin')
        ->assertOk()
        ->assertSee('/css/admin.css', false);
});

test('organization system links keep the organization title and scan path', function () {
    $organization = Organization::factory()->create([
        'name' => 'Chris Gold Ore Mining',
        'slug' => 'chris-gold-ore-mining',
    ]);

    $this->get('/organizations/chris-gold-ore-mining')
        ->assertOk()
        ->assertSee('Chris Gold Ore Mining - Compliance &amp; Attendance System', false)
        ->assertSee('window.tenantOrganization = {"name":"Chris Gold Ore Mining","slug":"chris-gold-ore-mining"}', false);

    $this->get('/organizations/chris-gold-ore-mining/scan/CHR-EMP001')
        ->assertRedirect('/organizations/chris-gold-ore-mining?employee_id=CHR-EMP001&action=scan');

    $this->get('/organizations/chris-gold-ore-mining/admin')
        ->assertOk()
        ->assertSee('Chris Gold Ore Mining - Admin Panel', false);
});

test('the super admin seed connects NGMA and its existing users', function () {
    $admin = User::factory()->create([
        'role' => 'admin',
        'organization_id' => null,
    ]);

    $this->seed(SuperAdminSeeder::class);

    $organization = Organization::query()
        ->with('subscriptionPlan')
        ->where('slug', 'julz-gold-ore-mining')
        ->firstOrFail();

    expect($organization->name)->toBe('NGMA')
        ->and($organization->subscriptionPlan?->name)->toBe('Starter')
        ->and($organization->status)->toBe('active');

    $this->assertDatabaseHas('users', [
        'id' => $admin->id,
        'organization_id' => $organization->id,
    ]);
});

test('the super admin seed restores NGMA contractor records', function () {
    $this->seed(SuperAdminSeeder::class);

    $julz = Organization::query()->where('slug', 'julz-gold-ore-mining-contractors')->firstOrFail();

    $this->assertDatabaseHas('organizations', [
        'name' => "Jul'z Gold Ore Mining",
        'slug' => 'julz-gold-ore-mining-contractors',
    ]);
    $this->assertDatabaseHas('organizations', [
        'name' => 'Chris Gold Ore Mining',
        'slug' => 'chris-gold-ore-mining',
    ]);
    $this->assertDatabaseHas('organizations', [
        'name' => 'Tels Gold Ore Mining',
        'slug' => 'tels-gold-ore-mining',
    ]);
    $this->assertDatabaseHas('users', [
        'organization_id' => $julz->id,
        'employee_id' => 'JULZ-ADMIN',
        'role' => 'admin',
    ]);
    $this->assertDatabaseHas('workers', [
        'organization_id' => $julz->id,
        'employee_id' => 'JULZ-EMP001',
    ]);
});
