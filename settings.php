<?php

declare (strict_types = 1); 

/**
 * Non-secret application mode. This file is tracked in Git.
 *
 * mock — local demo data, no API key, no .env, no external requests (default).
 * live — Geoapify Geocoding API via config.php and the local .env.
 */
return [
    'DATA_PROVIDER' => 'mock',
];