<?php

it('serves Swagger UI and the contract', function () {
    config(['docs.enabled' => true]);

    $this->get('/docs')->assertOk()->assertSee('/docs/openapi.yaml', false);
    $this->get('/docs/openapi.yaml')->assertOk()->assertHeader('Content-Type', 'application/yaml');
});

it('hides the documentation when disabled', function () {
    config(['docs.enabled' => false]);

    $this->get('/docs')->assertNotFound();
    $this->get('/docs/openapi.yaml')->assertNotFound();
});
