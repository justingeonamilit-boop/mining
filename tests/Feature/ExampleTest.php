<?php

it('redirects guests from the homepage to the super admin console', function () {
    $this->get('/')
        ->assertRedirect('/super-admin/dashboard');
});
