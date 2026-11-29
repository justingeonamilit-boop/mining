<?php

use App\Models\User;

test('legacy admin dashboard redirects to the default organization admin url', function () {
    $this->get('/admin/dashboard')
        ->assertRedirect('/organizations/julz-gold-ore-mining/admin');
});

test('user session can be replaced by admin login from admin dashboard', function () {
    $user = User::factory()->create([
        'employee_id' => 'USER001',
        'role' => 'user',
    ]);

    $admin = User::factory()->create([
        'employee_id' => 'ADMIN001',
        'role' => 'admin',
    ]);

    $response = $this
        ->actingAs($user)
        ->from('/admin/dashboard')
        ->post('/login', [
            'employee_id' => $admin->employee_id,
            'password' => 'password',
            'intended_role' => 'admin',
        ]);

    $response->assertRedirect('/organizations/julz-gold-ore-mining/admin');
    $this->assertAuthenticatedAs($admin);
});

test('payroll management includes searchable payroll records', function () {
    $dashboard = file_get_contents(resource_path('js/pages/AdminDashboard.vue'));

    expect($dashboard)
        ->toContain('v-model="payrollSearch"')
        ->toContain('placeholder="Search payroll..."')
        ->toContain('filteredPayrollWorkers')
        ->toContain('No payroll records found');
});
