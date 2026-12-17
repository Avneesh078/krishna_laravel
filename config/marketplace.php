<?php

// "LookOn" marketplace pages (home, compare sellers, dealer store).
return [
    'name' => 'LookOn',

    // The design shows other dealers, ratings, delivery times and platform totals that do not
    // exist yet. They are sample values for building the UI, so they show only on a local copy.
    // A live site shows real data only, unless MARKETPLACE_SAMPLE_DATA=true is set on purpose.
    'sample' => (bool) env('MARKETPLACE_SAMPLE_DATA', env('APP_ENV') === 'local'),

    'sample_stats' => ['brands' => '120+', 'stores' => '850+', 'products' => '5,600+'],
];
