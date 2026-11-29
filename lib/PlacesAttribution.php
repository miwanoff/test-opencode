<?php

declare(strict_types=1);

/**
 * Mode-aware attribution markup for the places result set.
 * Kept separate from the city attribution so each list is labeled correctly.
 */
final class PlacesAttribution
{
    public static function render(bool $isMock, string $attribution): string
    {
        if ($isMock) {
            return '<span>Демо-дані</span>';
        }

        $html = '<a href="https://www.geoapify.com/" target="_blank" rel="noopener">Powered by Geoapify</a>';
        if ($attribution !== '') {
            $html .= ' <span> · ' . htmlspecialchars($attribution, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</span>';
        }

        return $html;
    }
}
