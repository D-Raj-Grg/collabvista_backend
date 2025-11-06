<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Username Format Settings
    |--------------------------------------------------------------------------
    */
    'min_length' => 3,
    'max_length' => 30,

    /*
    |--------------------------------------------------------------------------
    | Username Change Cooldown
    |--------------------------------------------------------------------------
    | Days a user must wait before changing username again
    */
    'change_cooldown_days' => 14,

    /*
    |--------------------------------------------------------------------------
    | Reserved Usernames
    |--------------------------------------------------------------------------
    | Usernames that cannot be registered by users
    */
    'reserved' => [
        'admin', 'api', 'www', 'mail', 'smtp', 'support', 'help',
        'collabvista', 'official', 'verified', 'system', 'root',
        'administrator', 'moderator', 'staff', 'team', 'info',
        'contact', 'sales', 'billing', 'noreply', 'abuse',
        'security', 'privacy', 'terms', 'blog', 'status',
    ],

    /*
    |--------------------------------------------------------------------------
    | Auto-generation Settings
    |--------------------------------------------------------------------------
    */
    'auto_generation' => [
        'suffix_min'   => 100,      // Minimum random number
        'suffix_max'   => 999999,   // Maximum random number
        'max_attempts' => 10,      // Max attempts to generate unique username
    ],

    /*
    |--------------------------------------------------------------------------
    | Display Settings
    |--------------------------------------------------------------------------
    */
    'display_with_at_symbol' => true, // Show @username in UI
    'store_with_at_symbol'   => false,  // Do NOT store @ in database
];
