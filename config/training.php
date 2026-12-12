<?php

return [
    'mode' => env('JFITNESS_TRAINING_MODE', 'disabled'),
    'approval_reference' => env('JFITNESS_TRAINING_APPROVAL_REFERENCE'),
    'validity_rule' => env('JFITNESS_TRAINING_VALIDITY_RULE'),
    'cancellation_minutes' => env('JFITNESS_TRAINING_CANCELLATION_MINUTES'),
    'missed_rule' => env('JFITNESS_TRAINING_MISSED_RULE'),
];
