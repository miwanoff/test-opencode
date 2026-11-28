<?php

declare(strict_types=1);

/**
 * Configuration failures carry only curated, value-free diagnostic codes.
 * Messages are safe for server logs and for the manual diagnostic script,
 * but must never be shown to site visitors.
 */
final class ConfigException extends RuntimeException
{
}
