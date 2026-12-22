<?php

it('shows the Filament admin login page', function () {
    $this->get('/admin/login')->assertOk();
});

it('redirects guests from the admin panel to login', function () {
    $this->get('/admin')->assertRedirect('/admin/login');
});
