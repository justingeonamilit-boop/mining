<?php

use App\Models\Organization;

test('legacy user dashboard redirects to the default organization system url', function () {
    $this->get('/user/dashboard')
        ->assertRedirect('/organizations/julz-gold-ore-mining');
});

test('organization user shell exposes the organization name to the frontend', function () {
    $organization = Organization::factory()->create([
        'name' => 'Chris Gold Ore Mining',
        'slug' => 'chris-gold-ore-mining',
    ]);

    $this->get('/organizations/chris-gold-ore-mining')
        ->assertOk()
        ->assertSee('Chris Gold Ore Mining - Compliance &amp; Attendance System', false)
        ->assertSee('window.tenantOrganization = {"name":"Chris Gold Ore Mining","slug":"chris-gold-ore-mining"}', false);
});

test('legacy user compliance redirects to the default organization system url', function () {
    $this->get('/user/compliance')
        ->assertRedirect('/organizations/julz-gold-ore-mining');
});

test('julz organization system links keep the organization title and scan path', function () {
    Organization::factory()->create([
        'name' => "Jul'z Gold Ore Mining",
        'slug' => 'julz-gold-ore-mining',
    ]);

    $this->get('/organizations/julz-gold-ore-mining')
        ->assertOk()
        ->assertSee('Jul&#039;z Gold Ore Mining - Compliance &amp; Attendance System', false)
        ->assertSee('window.tenantOrganization = {"name":"Jul\'z Gold Ore Mining","slug":"julz-gold-ore-mining"}', false);

    $this->get('/organizations/julz-gold-ore-mining/scan/EMP001')
        ->assertRedirect('/organizations/julz-gold-ore-mining?employee_id=EMP001&action=scan');

    $this->get('/organizations/julz-gold-ore-mining/admin')
        ->assertOk()
        ->assertSee('Jul&#039;z Gold Ore Mining - Admin Panel', false);
});
