<?php

return [

    /*
    | The first admin, created by the seeder when no admin exists yet. The password is
    | only a starting point: the admin must change it at first sign-in.
    */
    'admin' => [
        'email' => env('ADMIN_EMAIL', 'admin@example.com'),
        'password' => env('ADMIN_PASSWORD', 'change-me-now'),
    ],

    /*
    | The youngest age that may register.
    */
    'minimum_age' => 22,

];
