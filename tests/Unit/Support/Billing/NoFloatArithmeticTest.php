<?php

/**
 * Money code must stay in integer minor units (LMS-007). Add new billing
 * namespaces here as invoice, discount, and payment code lands.
 */
arch('billing code does not use float math functions')
    ->expect([
        'App\Support\Billing',
        'App\Rules\MoneyAmount',
    ])
    ->not->toUse([
        'round',
        'floor',
        'ceil',
        'floatval',
        'fdiv',
        'fmod',
        'number_format',
    ]);
