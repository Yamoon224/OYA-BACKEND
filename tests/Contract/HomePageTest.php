<?php

it('presents the API and links to the applications', function () {
    config(['docs.enabled' => true, 'app.web_url' => 'https://site.test', 'app.backoffice_url' => 'https://staff.test']);

    $this->get('/')->assertOk()
        ->assertSee('Base de données connectée')
        ->assertSee('href="https://site.test"', false)
        ->assertSee('href="https://staff.test"', false)
        ->assertSee('href="/docs"', false)
        ->assertHeader('X-Content-Type-Options', 'nosniff');
});

it('does not link to a hidden documentation', function () {
    config(['docs.enabled' => false]);

    $this->get('/')->assertOk()->assertDontSee('href="/docs', false);
});
