<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Seeded Administrator
    |--------------------------------------------------------------------------
    |
    | The seeder creates exactly one J4U administrator. Set a strong password
    | in production; when it is left empty the seeder uses `password` on first
    | creation (change it after the first login).
    |
    */

    'name' => env('ADMIN_NAME', 'Admin'),

    'email' => env('ADMIN_EMAIL', 'admin@gmail.com'),

    'password' => env('ADMIN_PASSWORD'),

    /*
    |--------------------------------------------------------------------------
    | Demo Data
    |--------------------------------------------------------------------------
    |
    | Sample doctors and one finalized example deal are only seeded outside
    | production. Disable this to skip them in local/staging environments.
    |
    */

    'seed_demo_data' => env('ADMIN_SEED_DEMO_DATA', true),

];
