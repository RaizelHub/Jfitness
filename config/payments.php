<?php

return [
    'fulfillment' => [
        'mode' => env('JFITNESS_FULFILLMENT_MODE', 'disabled'),
        'approval_reference' => env('JFITNESS_FULFILLMENT_APPROVAL_REFERENCE'),
        'initial_purchase' => env('JFITNESS_INITIAL_PURCHASE_RULE'),
        'early_renewal' => env('JFITNESS_EARLY_RENEWAL_RULE'),
        'expired_renewal' => env('JFITNESS_EXPIRED_RENEWAL_RULE'),
        'day_pass' => env('JFITNESS_DAY_PASS_RULE'),
        'month_end' => env('JFITNESS_MONTH_END_RULE'),
        'business_cutoff' => env('JFITNESS_BUSINESS_CUTOFF'),
    ],
];
