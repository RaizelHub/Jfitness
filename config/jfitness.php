<?php

return [
    'gym_rates' => [
        ['name' => 'Yearly Membership', 'amount_cents' => 20000],
        ['name' => 'Monthly', 'amount_cents' => 50000],
        ['name' => 'Non-Member, 1st and 2nd payment', 'amount_cents' => 60000],
        ['name' => 'Regular Session', 'amount_cents' => 6000],
        ['name' => 'College', 'amount_cents' => 5000],
        ['name' => 'High School', 'amount_cents' => 4000],
    ],
    'android' => [
        'url' => env('JFITNESS_ANDROID_APK_URL'),
        'version' => env('JFITNESS_ANDROID_VERSION'),
        'information' => env('JFITNESS_ANDROID_RELEASE_INFORMATION'),
    ],
];
