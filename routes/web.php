<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// A visual review surface for the design system. Hidden everywhere but local development.
Route::get('/design', function () {
    abort_unless(app()->environment('local'), 404);

    return view('design');
});
