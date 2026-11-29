<?php

declare(strict_types=1);

require_once __DIR__ . '/lib/ConfigException.php';
require_once __DIR__ . '/lib/ConfigLoader.php';

/**
 * Loads City Guide settings from .env located next to this file.
 *
 * Usage: $config = require __DIR__ . '/config.php';
 *
 * Returns an array with GEOAPIFY_API_KEY, GEOAPIFY_GEOCODING_URL,
 * GEOAPIFY_PLACES_URL (optional, official default) and GEOAPIFY_RESULT_LIMIT.
 * Never print, dump or log the returned array:
 * it contains the API secret. Failures raise ConfigException with a
 * value-free diagnostic code; the entrypoint renders a neutral error page.
 */
return ConfigLoader::load(__DIR__ . DIRECTORY_SEPARATOR . '.env');
