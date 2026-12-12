<?php

return [
    'mode' => env('JFITNESS_ENTRY_MODE', 'disabled'),
    'approval_reference' => env('JFITNESS_ENTRY_APPROVAL_REFERENCE'),
    'rules' => env('JFITNESS_ENTRY_RULES', '[]'),
    'repeat_seconds' => env('JFITNESS_ENTRY_REPEAT_SECONDS'),
];
