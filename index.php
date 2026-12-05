<?php

declare(strict_types=1);

// Never let PHP render a default error page: it exposes stack traces and paths.
ini_set('display_errors', '0');

require_once __DIR__ . '/lib/ConfigException.php';
require_once __DIR__ . '/lib/CityProvider.php';
require_once __DIR__ . '/lib/GeoapifyProvider.php';
require_once __DIR__ . '/lib/MockProvider.php';
require_once __DIR__ . '/lib/CitySearch.php';
require_once __DIR__ . '/lib/PlaceProvider.php';
require_once __DIR__ . '/lib/MockPlaceProvider.php';
require_once __DIR__ . '/lib/GeoapifyPlacesProvider.php';
require_once __DIR__ . '/lib/PlacesRequest.php';
require_once __DIR__ . '/lib/PlacesAttribution.php';

$renderUnavailable = static function (): void {
    http_response_code(503);
    ?>
<!DOCTYPE html>
<html lang="uk">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>City Guide — недоступний</title>
    <link rel="stylesheet" href="assets/style.css">
</head>

<body>
    <main class="page">
        <h1>City Guide</h1>
        <section class="result" role="alert">
            <h2>Сервіс тимчасово недоступний</h2>
            <p>Спробуйте, будь ласка, пізніше.</p>
        </section>
    </main>
</body>

</html>
<?php
};

set_exception_handler(static function (Throwable $throwable) use ($renderUnavailable): void {
    while (ob_get_level() > 0) {
        @ob_end_clean();
    }

    // Only curated ConfigException messages carry detail; anything else is
    // logged by class/location alone so values or payloads cannot leak.
    $diagnostic = $throwable instanceof ConfigException
        ? $throwable->getMessage()
        : get_class($throwable) . '@' . basename($throwable->getFile()) . ':' . $throwable->getLine();
    error_log('CITY_GUIDE_FATAL: ' . $diagnostic);
    $renderUnavailable();
});

$settings = require __DIR__ . '/settings.php';
$dataProvider = (string) ($settings['DATA_PROVIDER'] ?? 'mock');
$isMock = $dataProvider === 'mock';

try {
    if ($dataProvider === 'mock') {
        $provider = new MockProvider();
        $placeProvider = new MockPlaceProvider();
    } elseif ($dataProvider === 'live') {
        $config = require __DIR__ . '/config.php';
        $provider = new GeoapifyProvider($config);
        $placeProvider = new GeoapifyPlacesProvider($config, $settings);
    } else {
        throw new ConfigException('INVALID_KEY:DATA_PROVIDER');
    }
} catch (ConfigException $e) {
    error_log('CITY_GUIDE_CONFIG: ' . $e->getMessage());
    $renderUnavailable();
    exit;
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$name = '';
$state = 'idle';
$candidates = [];
$chosen = null;
$dataSourceAttribution = '';
$message = '';
$placesState = PlacesRequest::initial();

$stored = isset($_SESSION['city_search']) && is_array($_SESSION['city_search'])
    ? $_SESSION['city_search']
    : [];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $action = (string) ($_POST['action'] ?? 'search');
    $placesActions = ['places_request', 'places_retry', 'places_select'];

    if (in_array($action, $placesActions, true)) {
        $name = (string) ($stored['name'] ?? '');
        $dataSourceAttribution = (string) ($stored['attribution'] ?? '');
        $chosenStored = isset($stored['chosen']) && is_array($stored['chosen'])
            ? $stored['chosen']
            : null;
        $chosenRaw = isset($stored['chosen_raw']) && is_array($stored['chosen_raw'])
            ? $stored['chosen_raw']
            : null;
        $storedPlaces = isset($stored['places']) && is_array($stored['places'])
            ? $stored['places']
            : PlacesRequest::initial();

        if ($chosenStored === null) {
            $state = 'error';
            $message = 'Спочатку виберіть місто.';
            $placesState = $storedPlaces;
        } else {
            $chosen = $chosenStored;
            $state = 'selected';

            if ($action === 'places_select') {
                $placesState = PlacesRequest::select($storedPlaces, (string) ($_POST['place_id'] ?? ''));
            } elseif ($chosenRaw === null) {
                $placesState = PlacesRequest::error((string) ($chosenStored['place_id'] ?? ''));
            } else {
                $placesState = PlacesRequest::perform($placeProvider, $chosenRaw);
            }

            $stored['places'] = $placesState;
            $_SESSION['city_search'] = $stored;
        }
    } elseif ($action === 'select') {
        $placeId = (string) ($_POST['place_id'] ?? '');
        $stored['places'] = PlacesRequest::initial();
        $_SESSION['city_search'] = $stored;
        $candidates = isset($stored['candidates']) && is_array($stored['candidates'])
            ? $stored['candidates']
            : [];
        $name = (string) ($stored['name'] ?? '');
        $dataSourceAttribution = (string) ($stored['attribution'] ?? '');

        foreach ($candidates as $candidate) {
            if (($candidate['place_id'] ?? '') === $placeId) {
                $chosen = $candidate;
                break;
            }
        }

        if ($chosen === null) {
            $state = 'error';
            $message = 'Вибране місто більше недоступне. Повторіть пошук.';
        } else {
            $state = 'selected';
            $stored['chosen'] = $chosen;
            $stored['chosen_raw'] = $stored['raw'][$chosen['source_index']] ?? $chosen;
            $_SESSION['city_search'] = $stored;
        }
    } else {
        $name = CitySearch::normalizeName((string) ($_POST['city'] ?? ''));
        $stored['places'] = PlacesRequest::initial();
        $_SESSION['city_search'] = $stored;

        if ($name === '') {
            $state = 'invalid';
            $message = 'Введіть назву міста.';
        } else {
            try {
                $payload = $provider->search($name);
                $results = isset($payload['results']) && is_array($payload['results'])
                    ? $payload['results']
                    : [];
                $candidates = CitySearch::filterValid($results);
                $dataSourceAttribution = CitySearch::dataSourceAttribution($payload);

                $_SESSION['city_search'] = [
                    'name' => $name,
                    'candidates' => $candidates,
                    'raw' => $results,
                    'attribution' => $dataSourceAttribution,
                    'chosen' => null,
                    'chosen_raw' => null,
                    'places' => PlacesRequest::initial(),
                ];

                if (count($candidates) === 0) {
                    $state = 'not_found';
                } elseif (count($candidates) === 1) {
                    $state = 'single';
                    $chosen = $candidates[0];
                    $_SESSION['city_search']['chosen'] = $chosen;
                    $_SESSION['city_search']['chosen_raw'] = $results[$chosen['source_index']] ?? $chosen;
                } else {
                    $state = 'multiple';
                }
            } catch (RuntimeException $e) {
                $state = 'error';
                $message = 'Не вдалося отримати дані про місто. Спробуйте ще раз.';
            }
        }
    }
}

$e = static function (string $value): string {
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};

$placeLabel = static function (array $city) use ($e): string {
    $parts = [];
    if (($city['name'] ?? '') !== '') {
        $parts[] = $e((string) $city['name']);
    }
    $detail = array_filter([
        (string) ($city['region'] ?? ''),
        (string) ($city['country'] ?? ''),
    ], static function (string $value): bool {
        return $value !== '';
    });
    if ($detail !== []) {
        $parts[] = $e(implode(', ', $detail));
    }

    return implode(' — ', $parts);
};
?>
<!DOCTYPE html>
<html lang="uk">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>City Guide — пошук міста</title>
    <link rel="stylesheet" href="assets/style.css">
</head>

<body>
    <main class="page">
        <h1>City Guide</h1>
        <p class="lead">Введіть назву міста, щоб обрати його для подальшого пошуку місць.</p>

        <?php if ($isMock): ?>
        <p class="badge" data-demo-badge>Демо-дані</p>
        <?php endif; ?>

        <form method="post" action="" class="search-form" data-city-search="search">
            <input type="hidden" name="action" value="search">
            <label for="city">Назва міста</label>
            <input id="city" name="city" type="text" value="<?= $e($name) ?>" autocomplete="off">
            <button type="submit">Шукати</button>
        </form>

        <div id="loading" class="loading" hidden>Завантаження…</div>

        <?php if ($state === 'invalid'): ?>
        <p class="message" role="alert"><?= $e($message) ?></p>
        <?php elseif ($state === 'not_found'): ?>
        <section class="result" role="status">
            <h2>Місто не знайдено</h2>
            <p><?= $e($name) ?>: за вашим запитом немає придатних збігів.</p>
            <form method="post" action="" data-city-search="search">
                <input type="hidden" name="action" value="search">
                <input type="hidden" name="city" value="<?= $e($name) ?>">
                <button type="submit">Повторити пошук</button>
            </form>
        </section>
        <?php elseif ($state === 'error'): ?>
        <section class="result" role="alert">
            <h2>Помилка запиту</h2>
            <p><?= $e($message) ?></p>
            <form method="post" action="" data-city-search="search">
                <input type="hidden" name="action" value="search">
                <input type="hidden" name="city" value="<?= $e($name) ?>">
                <button type="submit">Повторити пошук</button>
            </form>
        </section>
        <?php elseif ($state === 'single' || $state === 'selected'): ?>
        <section class="result" role="status">
            <h2>Обране місто</h2>
            <p class="chosen"><?= $placeLabel($chosen ?? []) ?></p>
            <p class="hint">Місто збережено для наступного кроку.</p>
        </section>
        <?php elseif ($state === 'multiple'): ?>
        <section class="result">
            <h2>Уточніть місто</h2>
            <p class="hint">Знайдено кілька збігів. Виберіть потрібний.</p>
            <ul class="cities">
                <?php foreach ($candidates as $candidate): ?>
                <li>
                    <form method="post" action="">
                        <input type="hidden" name="action" value="select">
                        <button type="submit" name="place_id" value="<?= $e((string) $candidate['place_id']) ?>">
                            <?= $placeLabel($candidate) ?>
                        </button>
                    </form>
                </li>
                <?php endforeach; ?>
            </ul>
        </section>
        <?php endif; ?>

        <?php if (in_array($state, ['single', 'multiple', 'selected'], true)): ?>
        <footer class="attribution">
            <?php if ($isMock): ?>
            <span><?= $e($dataSourceAttribution !== '' ? $dataSourceAttribution : 'Демо-дані') ?></span>
            <?php else: ?>
            <a href="https://www.geoapify.com/" target="_blank" rel="noopener">Powered by Geoapify</a>
            <?php if ($dataSourceAttribution !== ''): ?>
            <span> · <?= $e($dataSourceAttribution) ?></span>
            <?php endif; ?>
            <?php endif; ?>
        </footer>
        <?php endif; ?>

        <?php if ($chosen !== null): ?>
        <section class="places" aria-labelledby="places-heading">
            <h2 id="places-heading">Цікаві місця</h2>
            <p class="hint">Місця для обраного міста: <?= $placeLabel($chosen) ?>.</p>

            <?php if (($placesState['status'] ?? PlacesRequest::IDLE) === PlacesRequest::IDLE): ?>
            <form method="post" action="" data-places-form="request">
                <input type="hidden" name="action" value="places_request">
                <button type="submit">Показати місця</button>
            </form>
            <?php elseif (($placesState['status'] ?? '') === PlacesRequest::READY): ?>
            <ul class="places-list">
                <?php foreach ($placesState['rows'] ?? [] as $row): ?>
                <?php
                    $rowId = (string) ($row['place_id'] ?? '');
                    $isSelected = ($placesState['selected'] ?? null) === $rowId;
                ?>
                <li class="place-row<?= $isSelected ? ' is-selected' : '' ?>" data-place-id="<?= $e($rowId) ?>">
                    <form method="post" action="" data-places-form="select">
                        <input type="hidden" name="action" value="places_select">
                        <input type="hidden" name="place_id" value="<?= $e($rowId) ?>">
                        <button type="submit" aria-pressed="<?= $isSelected ? 'true' : 'false' ?>">
                            <span class="place-name"><?= $e((string) ($row['name'] ?? '')) ?></span>
                            <?php if (($row['category'] ?? '') !== ''): ?>
                            <span class="place-category"><?= $e((string) $row['category']) ?></span>
                            <?php endif; ?>
                            <?php if (($row['info'] ?? '') !== ''): ?>
                            <span class="place-info"><?= $e((string) $row['info']) ?></span>
                            <?php endif; ?>
                        </button>
                    </form>
                </li>
                <?php endforeach; ?>
            </ul>
            <form method="post" action="" data-places-form="refresh">
                <input type="hidden" name="action" value="places_retry">
                <button type="submit">Оновити список</button>
            </form>

            <?php $selectedRow = PlacesList::findSelected($placesState['rows'] ?? [], $placesState['selected'] ?? null); ?>
            <?php if ($selectedRow !== null): ?>
            <section class="place-details" aria-labelledby="place-details-heading" data-place-details>
                <h3 id="place-details-heading">Деталі місця</h3>
                <p class="place-details-name"><?= $e((string) ($selectedRow['name'] ?? '')) ?></p>
                <?php if (!empty($selectedRow['categories'])): ?>
                <p class="place-details-row"><span class="place-details-label">Категорії:</span> <?= $e(implode(', ', $selectedRow['categories'])) ?></p>
                <?php endif; ?>
                <?php if (!empty($selectedRow['address_lines'])): ?>
                <p class="place-details-row"><span class="place-details-label">Адреса:</span> <?= $e(implode(', ', $selectedRow['address_lines'])) ?></p>
                <?php endif; ?>
                <?php
                    $detailLat = $selectedRow['lat'] ?? null;
                    $detailLon = $selectedRow['lon'] ?? null;
                    $hasCoords = is_numeric($detailLat) && is_numeric($detailLon);
                ?>
                <?php if ($hasCoords): ?>
                <p class="place-details-row"><span class="place-details-label">Координати:</span> <?= $e(number_format((float) $detailLat, 5, '.', '') . ', ' . number_format((float) $detailLon, 5, '.', '')) ?></p>
                <?php endif; ?>
            </section>
            <?php endif; ?>
            <?php else: ?>
            <?php $isError = ($placesState['status'] ?? '') === PlacesRequest::ERROR; ?>
            <section class="result" role="<?= $isError ? 'alert' : 'status' ?>">
                <h3><?= $isError ? 'Помилка запиту місць' : 'Місць не знайдено' ?></h3>
                <p><?= $isError ? 'Не вдалося отримати місця. Спробуйте ще раз.' : 'Для обраного міста немає придатних місць.' ?></p>
                <form method="post" action="" data-places-form="retry">
                    <input type="hidden" name="action" value="places_retry">
                    <button type="submit">Повторити запит</button>
                </form>
            </section>
            <?php endif; ?>

            <?php if (($placesState['status'] ?? PlacesRequest::IDLE) !== PlacesRequest::IDLE): ?>
            <footer class="attribution places-attribution">
                <?= PlacesAttribution::render($isMock, (string) ($placesState['attribution'] ?? '')) ?>
            </footer>
            <?php endif; ?>
        </section>
        <?php endif; ?>
    </main>
    <script src="assets/app.js"></script>
</body>

</html>