<?php

declare(strict_types=1);

/**
 * Pure helpers for the places search-radius options.
 *
 * The configured option list and the default live in settings.php. These
 * helpers only normalise and validate them, so a crafted POST value can never
 * reach the provider. No I/O, no secrets.
 */
final class RadiusOptions
{
    /**
     * Normalise a configured option list to ordered, unique, positive metres.
     *
     * @param array $configured Raw PLACES_RADIUS_OPTIONS value.
     * @return list<int>
     */
    public static function values(array $configured): array
    {
        $values = [];
        foreach ($configured as $value) {
            if (!is_numeric($value)) {
                continue;
            }
            $meters = (int) $value;
            if ($meters < 1 || in_array($meters, $values, true)) {
                continue;
            }
            $values[] = $meters;
        }

        return $values;
    }

    /**
     * Build labelled options for the selector.
     *
     * @param array $configured Raw PLACES_RADIUS_OPTIONS value.
     * @return list<array{value: int, label: string}>
     */
    public static function options(array $configured): array
    {
        $options = [];
        foreach (self::values($configured) as $meters) {
            $options[] = [
                'value' => $meters,
                'label' => self::label($meters),
            ];
        }

        return $options;
    }

    /**
     * Accept only an offered radius; otherwise use the fallback. When even the
     * fallback is not offered, the first configured option keeps the selector
     * and the provider in agreement.
     *
     * @param mixed $posted Raw posted value.
     * @param list<int> $values Offered metres.
     * @param int $fallback Preferred metres when the posted value is rejected.
     */
    public static function resolve($posted, array $values, int $fallback): int
    {
        if (is_numeric($posted)) {
            $meters = (int) $posted;
            if (in_array($meters, $values, true)) {
                return $meters;
            }
        }

        if (in_array($fallback, $values, true)) {
            return $fallback;
        }

        return $values[0] ?? $fallback;
    }

    public static function label(int $meters): string
    {
        if ($meters % 1000 === 0) {
            return intdiv($meters, 1000) . ' км';
        }

        return number_format($meters / 1000, 1, ',', '') . ' км';
    }
}
