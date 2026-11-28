<?php

declare(strict_types=1);

require_once __DIR__ . '/CityProvider.php';

/**
 * Deterministic demo data in the documented Geoapify response shape.
 * No configuration, no secret file and no I/O are used.
 */
final class MockProvider implements CityProvider
{
    public const EMPTY_QUERY = 'mock:empty';
    public const ERROR_QUERY = 'mock:error';
    public const ONE_QUERY = 'mock:one';
    public const MULTIPLE_QUERY = 'mock:multiple';

    public function search(string $name): array
    {
        $query = trim($name);
        $latin = strtolower($query);

        if ($latin === self::ERROR_QUERY) {
            throw new RuntimeException('Mock provider failure.');
        }
        if ($latin === self::EMPTY_QUERY) {
            return ['results' => []];
        }
        if ($latin === self::ONE_QUERY
            || in_array($query, ['Київ', 'київ', 'КИЇВ'], true)
            || in_array($latin, ['kyiv', 'kiev'], true)
        ) {
            return ['results' => [$this->kyiv()]];
        }
        if ($latin === self::MULTIPLE_QUERY || in_array($query, ['Львів', 'львів', 'ЛЬВІВ'], true)) {
            return ['results' => $this->sameNamedLviv()];
        }
        if (in_array($query, ['Одеса', 'одеса', 'ОДЕСА'], true)) {
            return ['results' => [$this->odesa()]];
        }

        return ['results' => []];
    }

    private function kyiv(): array
    {
        return $this->place([
            'place_id' => 'mock-place-kyiv',
            'name' => 'Київ',
            'country' => 'Ukraine',
            'state' => 'Kyiv City',
            'lat' => 50.45,
            'lon' => 30.52,
        ]);
    }

    private function odesa(): array
    {
        return $this->place([
            'place_id' => 'mock-place-odesa',
            'name' => 'Одеса',
            'country' => 'Ukraine',
            'state' => 'Odesa Oblast',
            'lat' => 46.48,
            'lon' => 30.72,
        ]);
    }

    /**
     * Same-named cities plus invalid types for the shared filter contract.
     */
    private function sameNamedLviv(): array
    {
        return [
            $this->place([
                'place_id' => 'mock-place-lviv-ua',
                'name' => 'Львів',
                'country' => 'Ukraine',
                'state' => 'Lviv Oblast',
                'lat' => 49.84,
                'lon' => 24.03,
            ]),
            $this->place([
                'place_id' => 'mock-place-lviv-pl',
                'name' => 'Lviv',
                'country' => 'Poland',
                'state' => 'Lower Silesia',
                'lat' => 51.11,
                'lon' => 17.03,
            ]),
            $this->place([
                'place_id' => 'mock-place-lviv-us',
                'name' => 'Lviv',
                'country' => 'United States',
                'state' => 'Iowa',
                'lat' => 43.02,
                'lon' => -92.01,
            ]),
            $this->place([
                'result_type' => 'district',
                'place_id' => 'mock-district-lviv',
                'name' => 'Lvivskyi District',
            ]),
            $this->place([
                'result_type' => 'county',
                'place_id' => 'mock-county-lviv',
                'name' => 'Lviv County',
            ]),
            $this->place([
                'result_type' => '',
                'place_id' => 'mock-unknown-lviv',
                'name' => 'Unknown area',
            ]),
        ];
    }

    private function place(array $overrides): array
    {
        return array_merge([
            'result_type' => 'city',
            'place_id' => '',
            'name' => '',
            'country' => '',
            'state' => '',
            'county' => '',
            'lat' => 0.0,
            'lon' => 0.0,
            'rank' => ['confidence' => 1.0],
            'datasource' => ['attribution' => 'Демо-набір даних'],
        ], $overrides);
    }
}
