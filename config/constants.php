<?php

return [
    'default_org_plan_slug' => [
        'CREATOR' => 'free-creator',
        'BRAND'   => 'free-brand',
        'default' => 'free', // Fallback for non-CollabVista users
    ],
    'free_plan_trial_days'    => env('FREE_PLAN_TRIAL_DAYS', 7),
    'trial_grace_period_days' => env('TRIAL_GRACE_PERIOD_DAYS', 0),
];
