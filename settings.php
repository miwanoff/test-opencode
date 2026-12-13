<?php

declare (strict_types = 1); 

/**
 * Non-secret application mode. This file is tracked in Git.
 *
 * mock — local demo data, no API key, no .env, no external requests.
 * live — Geoapify Geocoding API via config.php and the local .env (default).
 */
return [
    'DATA_PROVIDER' => 'live',

    // Non-secret defaults for the places query. These are technical defaults,
    // not product decisions; live verification may adjust them.
    'PLACES_RADIUS' => 3000,
    'PLACES_RADIUS_OPTIONS' => [1000, 3000, 5000, 10000],
    'PLACES_CATEGORIES' => 'tourism.sights,catering.cafe,catering.restaurant,leisure.park,entertainment.museum',
    // A mixed-category request is ranked by prominence. With 12 results the
    // cafes can be crowded out entirely; 30 keeps every category visible in
    // the live sample for Kyiv and Kharkiv without adding a second request.
    'PLACES_LIMIT' => 30,
    'PLACES_LIMIT_OPTIONS' => [12, 30, 50],
];