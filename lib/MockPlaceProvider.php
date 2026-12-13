<?php

declare(strict_types=1);

require_once __DIR__ . '/PlaceProvider.php';

/**
 * Deterministic demo places in the documented Geoapify Places shape.
 * No configuration, no secret file and no I/O are used.
 */
final class MockPlaceProvider implements PlaceProvider
{
    public const EMPTY_CITY_ID = 'mock:places-empty';
    public const ERROR_CITY_ID = 'mock:places-error';
    public const SPARSE_CITY_ID = 'mock:places-sparse';

    public function search(array $city, ?int $radiusMeters = null, ?int $limit = null): array
    {
        $cityId = (string) ($city['place_id'] ?? '');

        if ($cityId === self::ERROR_CITY_ID) {
            throw new RuntimeException('Mock places provider failure.');
        }
        if ($cityId === self::EMPTY_CITY_ID) {
            return ['results' => []];
        }
        if ($cityId === self::SPARSE_CITY_ID) {
            return ['results' => [$this->sparsePlace()]];
        }

        return ['results' => $this->interestingPlaces()];
    }

    private function interestingPlaces(): array
    {
        return [
            $this->place([
                'place_id' => 'mock-place-kyiv-cafe',
                'name' => 'Кав’ярня «Хрещатик»',
                'categories' => ['catering.cafe'],
                'address_line1' => 'вул. Хрещатик, 12',
                'address_line2' => 'Київ',
                'lat' => 50.4498,
                'lon' => 30.5238,
            ]),
            $this->place([
                'place_id' => 'mock-place-kyiv-museum',
                'name' => 'Музей історії міста',
                'categories' => ['entertainment.museum'],
                'address_line1' => 'вул. Інститутська, 4',
                'address_line2' => 'Київ',
                'lat' => 50.4481,
                'lon' => 30.5321,
            ]),
            $this->place([
                'place_id' => 'mock-place-kyiv-park',
                'name' => 'Парк Шевченка',
                'categories' => ['leisure.park'],
                'address_line1' => 'вул. Володимирський узвіз, 2',
                'address_line2' => 'Київ',
                'lat' => 50.4501,
                'lon' => 30.5220,
            ]),
        ];
    }

    private function sparsePlace(): array
    {
        return [
            'place_id' => 'mock-place-sparse',
            'name' => 'Місце без додаткових даних',
            'categories' => [],
            'address_line1' => '',
            'address_line2' => '',
            'lat' => null,
            'lon' => null,
            'datasource' => ['attribution' => 'Демо-набір даних'],
        ];
    }

    private function place(array $overrides): array
    {
        return array_merge([
            'place_id' => '',
            'name' => '',
            'categories' => [],
            'address_line1' => '',
            'address_line2' => '',
            'lat' => null,
            'lon' => null,
            'datasource' => ['attribution' => 'Демо-набір даних'],
        ], $overrides);
    }
}
