<?php

declare(strict_types=1);

/**
 * Pure helpers for the places result-count options.
 *
 * The configured option list and the default live in settings.php. These
 * helpers only normalise and validate them, so a crafted POST value can never
 * reach the provider. No I/O, no secrets.
 */
final class LimitOptions
{
    /**
     * Normalise a configured option list to ordered, unique, positive counts.
     *
     * @param array $configured Raw PLACES_LIMIT_OPTIONS value.
     * @return list<int>
     */
    public static function values(array $configured): array
    {
        $values = [];
        foreach ($configured as $value) {
            if (!is_numeric($value)) {
                continue;
            }
            $count = (int) $value;
            if ($count < 1 || in_array($count, $values, true)) {
                continue;
            }
            $values[] = $count;
        }

        return $values;
    }

    /**
     * Build labelled options for the selector.
     *
     * @param array $configured Raw PLACES_LIMIT_OPTIONS value.
     * @return list<array{value: int, label: string}>
     */
    public static function options(array $configured): array
    {
        $options = [];
        foreach (self::values($configured) as $count) {
            $options[] = [
                'value' => $count,
                'label' => self::label($count),
            ];
        }

        return $options;
    }

    /**
     * Accept only an offered count; otherwise use the fallback. When even the
     * fallback is not offered, the first configured option keeps the selector
     * and the provider in agreement.
     *
     * @param mixed $posted Raw posted value.
     * @param list<int> $values Offered counts.
     * @param int $fallback Preferred count when the posted value is rejected.
     */
    public static function resolve($posted, array $values, int $fallback): int
    {
        if (is_numeric($posted)) {
            $count = (int) $posted;
            if (in_array($count, $values, true)) {
                return $count;
            }
        }

        if (in_array($fallback, $values, true)) {
            return $fallback;
        }

        return $values[0] ?? $fallback;
    }

    public static function label(int $count): string
    {
        $lastDigit = $count % 10;
        $lastTwo = $count % 100;

        if ($lastDigit === 1 && $lastTwo !== 11) {
            return $count . ' місце';
        }
        if ($lastDigit >= 2 && $lastDigit <= 4 && ($lastTwo < 12 || $lastTwo > 14)) {
            return $count . ' місця';
        }

        return $count . ' місць';
    }
}
