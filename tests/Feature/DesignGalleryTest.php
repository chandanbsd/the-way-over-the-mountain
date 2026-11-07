<?php

it('shows the gallery locally', function () {
    app()->detectEnvironment(fn () => 'local');

    $this->get('/design')->assertOk()->assertSee('Design gallery');
});

it('hides the gallery in production', function () {
    app()->detectEnvironment(fn () => 'production');

    $this->get('/design')->assertNotFound();
});
