<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Preseeded Super Admin
    |--------------------------------------------------------------------------
    |
    | These credentials are used by the SuperAdminSeeder to create the single
    | preseeded super admin account. Change them before your first seed (or in
    | your .env) so production never starts with the public defaults.
    |
    */

    'super_admin' => [
        'name' => env('SUPER_ADMIN_NAME', 'Alex Morgan'),
        'email' => env('SUPER_ADMIN_EMAIL', 'superadmin@eventhub.test'),
        'password' => env('SUPER_ADMIN_PASSWORD', 'SuperAdmin@123'),
    ],

];
