<?php

declare (strict_types = 1); 

/**
 * Non-secret application mode. This file is tracked in Git.
 *
 * mock — local demo data, no API key, no .env, no external requests (default).
 * live — Geoapify Geocoding API via config.php and the local .env.
 */
return [
    'DATA_PROVIDER' => 'live',

    // Non-secret defaults for the initial places query. These are technical
    // defaults, not product decisions; live verification may adjust them.
    'PLACES_RADIUS' => 3000,
    'PLACES_CATEGORIES' => 'tourism.sights,catering.cafe,catering.restaurant,leisure.park,entertainment.museum',
    'PLACES_LIMIT' => 12,
];