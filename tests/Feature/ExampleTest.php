<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('GET / redirects to /admin', function () {
    $response = $this->get('/');

    $response->assertRedirect('/admin');
});

test('visiting /admin as a guest redirects to login', function () {
    $response = $this->get('/admin');

    $response->assertRedirect('/admin/login');
});

test('/admin/login returns a successful response', function () {
    $response = $this->get('/admin/login');

    $response->assertStatus(200);
});
