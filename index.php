<?php

declare(strict_types=1);

// Never let PHP render a default error page: it exposes stack traces and paths.
ini_set('display_errors', '0');

// Bust the browser stylesheet cache when the file changes on disk.
$styleVersion = (int) (@filemtime(__DIR__ . '/assets/style.css') ?: 0);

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
require_once __DIR__ . '/lib/RadiusOptions.php';
require_once __DIR__ . '/lib/LimitOptions.php';

$renderUnavailable = static function () use ($styleVersion): void {
    http_response_code(503);
    ?>
<!DOCTYPE html>
<html lang="uk">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>City Guide — недоступний</title>
    <link rel="stylesheet" href="assets/style.css?v=<?= $styleVersion ?>">
</head>

<body>
    <main class="page">
        <h1>City Guide</h1>
        <section class="result result--error" role="alert">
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
// Non-secret test seam: fixture suites pin the mock provider regardless of the
// tracked default, so they never load config.php or touch the network.
$dataProvider = defined('CITY_GUIDE_DATA_PROVIDER_OVERRIDE')
    ? (string) CITY_GUIDE_DATA_PROVIDER_OVERRIDE
    : (string) ($settings['DATA_PROVIDER'] ?? 'mock');
$isMock = $dataProvider === 'mock';
$categoryOptions = PlacesList::filterOptions((string) ($settings['PLACES_CATEGORIES'] ?? ''));
$categoryValues = array_map(static function (array $option): string {
    return (string) $option['value'];
}, $categoryOptions);
$radiusOptions = RadiusOptions::options((array) ($settings['PLACES_RADIUS_OPTIONS'] ?? []));
$radiusValues = array_map(static function (array $option): int {
    return (int) $option['value'];
}, $radiusOptions);
$defaultRadius = RadiusOptions::resolve(
    null,
    $radiusValues,
    (int) ($settings['PLACES_RADIUS'] ?? 0)
);
$limitOptions = LimitOptions::options((array) ($settings['PLACES_LIMIT_OPTIONS'] ?? []));
$limitValues = array_map(static function (array $option): int {
    return (int) $option['value'];
}, $limitOptions);
$defaultLimit = LimitOptions::resolve(
    null,
    $limitValues,
    (int) ($settings['PLACES_LIMIT'] ?? 0)
);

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
$placesState = PlacesRequest::initial($defaultRadius, $defaultLimit);

$stored = isset($_SESSION['city_search']) && is_array($_SESSION['city_search'])
    ? $_SESSION['city_search']
    : [];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $action = (string) ($_POST['action'] ?? 'search');
    $placesActions = ['places_request', 'places_retry', 'places_select', 'places_filter'];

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
            : PlacesRequest::initial($defaultRadius, $defaultLimit);

        if ($chosenStored === null) {
            $state = 'error';
            $message = 'Спочатку виберіть місто.';
            $placesState = $storedPlaces;
        } else {
            $chosen = $chosenStored;
            $state = 'selected';

            // Refresh/retry repeats the last scope unless a valid new value is posted.
            $storedRadius = RadiusOptions::resolve(
                $storedPlaces['radius'] ?? null,
                $radiusValues,
                $defaultRadius
            );
            $storedLimit = LimitOptions::resolve(
                $storedPlaces['limit'] ?? null,
                $limitValues,
                $defaultLimit
            );

            if ($action === 'places_select') {
                $placesState = PlacesRequest::select($storedPlaces, (string) ($_POST['place_id'] ?? ''));
            } elseif ($action === 'places_filter') {
                $placesState = PlacesRequest::filter(
                    $storedPlaces,
                    (string) ($_POST['category'] ?? ''),
                    $categoryValues
                );
            } elseif ($chosenRaw === null) {
                $placesState = PlacesRequest::error(
                    (string) ($chosenStored['place_id'] ?? ''),
                    $storedRadius,
                    $storedLimit
                );
            } else {
                $requestRadius = RadiusOptions::resolve(
                    $_POST['radius'] ?? null,
                    $radiusValues,
                    $action === 'places_retry' ? $storedRadius : $defaultRadius
                );
                $requestLimit = LimitOptions::resolve(
                    $_POST['limit'] ?? null,
                    $limitValues,
                    $action === 'places_retry' ? $storedLimit : $defaultLimit
                );
                $placesState = PlacesRequest::perform($placeProvider, $chosenRaw, $requestRadius, $requestLimit);
            }

            $stored['places'] = $placesState;
            $_SESSION['city_search'] = $stored;
        }
    } elseif ($action === 'select') {
        $placeId = (string) ($_POST['place_id'] ?? '');
        $stored['places'] = PlacesRequest::initial($defaultRadius, $defaultLimit);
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
        $stored['places'] = PlacesRequest::initial($defaultRadius, $defaultLimit);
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
                    'places' => PlacesRequest::initial($defaultRadius, $defaultLimit),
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

$activeRadius = RadiusOptions::resolve(
    $placesState['radius'] ?? null,
    $radiusValues,
    $defaultRadius
);
$activeLimit = LimitOptions::resolve(
    $placesState['limit'] ?? null,
    $limitValues,
    $defaultLimit
);

$categoryTone = static function (string $category): string {
    $key = strtolower(trim($category));
    $tones = [
        'tourism.sights' => 'sights',
        'catering.cafe' => 'cafe',
        'catering.restaurant' => 'restaurant',
        'leisure.park' => 'park',
        'entertainment.museum' => 'museum',
    ];

    foreach ($tones as $prefix => $tone) {
        if ($key === $prefix || strpos($key, $prefix . '.') === 0) {
            return $tone;
        }
    }

    return '';
};

$radiusControl = static function () use ($e, $radiusOptions, $activeRadius): string {
    $html = '<span class="radius-field">';
    $html .= '<label for="radius">Радіус пошуку</label>';
    $html .= '<select id="radius" name="radius">';
    foreach ($radiusOptions as $option) {
        $value = (int) $option['value'];
        $selected = $value === $activeRadius ? ' selected' : '';
        $html .= '<option value="' . $value . '"' . $selected . '>' . $e((string) $option['label']) . '</option>';
    }
    $html .= '</select>';
    $html .= '</span>';

    return $html;
};

$limitControl = static function () use ($e, $limitOptions, $activeLimit): string {
    $html = '<span class="limit-field">';
    $html .= '<label for="limit">Кількість місць</label>';
    $html .= '<select id="limit" name="limit">';
    foreach ($limitOptions as $option) {
        $value = (int) $option['value'];
        $selected = $value === $activeLimit ? ' selected' : '';
        $html .= '<option value="' . $value . '"' . $selected . '>' . $e((string) $option['label']) . '</option>';
    }
    $html .= '</select>';
    $html .= '</span>';

    return $html;
};
?>
<!DOCTYPE html>
<html lang="uk">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>City Guide — пошук міста</title>
    <link rel="stylesheet" href="assets/style.css?v=<?= $styleVersion ?>">
</head>

<body>
    <a class="skip-link" href="#main-content">Перейти до вмісту</a>

    <main class="page page--guide<?= ($state === 'idle' && $chosen === null) ? ' page--guide--intro' : '' ?>" id="main-content">
        <header class="topbar">
            <span class="brand">City Guide</span>
            <div class="topbar__meta">
                <?php if ($chosen !== null && (string) ($chosen['name'] ?? '') !== ''): ?>
                <span class="topbar-status">
                    <span class="topbar-status__dot" aria-hidden="true"></span>
                    <span class="topbar-status__name"><?= $e((string) $chosen['name']) ?></span>
                    <span class="visually-hidden"> — обране місто</span>
                </span>
                <?php endif; ?>
                <?php if ($isMock): ?>
                <p class="badge" data-demo-badge>Демо-дані</p>
                <?php endif; ?>
            </div>
        </header>

        <header class="masthead">
            <h1 class="hero-title">
                <span class="hero-title__lead">Знайдіть</span>
                <span class="hero-title__accent">місто</span>
            </h1>
            <p class="lead">Введіть назву міста, щоб обрати його для подальшого пошуку місць.</p>

            <form method="post" action="" class="search-form" data-city-search="search">
                <input type="hidden" name="action" value="search">
                <label for="city">Назва міста</label>
                <div class="search-bar">
                    <input id="city" name="city" type="text" value="<?= $e($name) ?>" autocomplete="off"<?php if ($state === 'invalid'): ?> aria-invalid="true" aria-describedby="city-message"<?php endif; ?>>
                    <button type="submit">Шукати</button>
                </div>
            </form>

            <div id="loading" class="loading" role="status" aria-live="polite" hidden>Завантаження…</div>
        </header>

        <div class="workspace">
        <?php if ($state === 'invalid'): ?>
        <p class="message" id="city-message" role="alert"><?= $e($message) ?></p>
        <?php elseif ($state === 'not_found'): ?>
        <section class="result result--notice" role="status">
            <h2>Місто не знайдено</h2>
            <p><?= $e($name) ?>: за вашим запитом немає придатних збігів.</p>
            <form method="post" action="" data-city-search="search">
                <input type="hidden" name="action" value="search">
                <input type="hidden" name="city" value="<?= $e($name) ?>">
                <button type="submit">Повторити пошук</button>
            </form>
        </section>
        <?php elseif ($state === 'error'): ?>
        <section class="result result--error" role="alert">
            <h2>Помилка запиту</h2>
            <p><?= $e($message) ?></p>
            <form method="post" action="" data-city-search="search">
                <input type="hidden" name="action" value="search">
                <input type="hidden" name="city" value="<?= $e($name) ?>">
                <button type="submit">Повторити пошук</button>
            </form>
        </section>
        <?php elseif ($state === 'single' || $state === 'selected'): ?>
        <section class="result result--chosen" role="status">
            <h2>Обране місто</h2>
            <p class="chosen"><?= $placeLabel($chosen ?? []) ?></p>
            <p class="hint">Місто збережено для наступного кроку.</p>
        </section>
        <?php elseif ($state === 'multiple'): ?>
        <section class="result result--choice">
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
                <?= $radiusControl() ?>
                <?= $limitControl() ?>
                <button type="submit">Показати місця</button>
            </form>
            <?php elseif (($placesState['status'] ?? '') === PlacesRequest::READY): ?>
            <?php
                $activeFilter = (string) ($placesState['filter'] ?? '');
                $visibleRows = PlacesList::filterRows($placesState['rows'] ?? [], $activeFilter);
                $filterChoices = array_merge([['value' => '', 'label' => 'Усі']], $categoryOptions);
            ?>
            <form method="post" action="" data-places-form="refresh" class="places-refresh">
                <input type="hidden" name="action" value="places_retry">
                <?= $radiusControl() ?>
                <?= $limitControl() ?>
                <button type="submit">Оновити список</button>
            </form>
            <?php if ($categoryOptions !== []): ?>
            <nav class="places-filters" aria-label="Фільтр за категорією">
                <?php foreach ($filterChoices as $option): ?>
                <?php
                    $optionValue = (string) $option['value'];
                    $isActiveFilter = $activeFilter === $optionValue;
                ?>
                <form method="post" action="" data-category-filter="filter">
                    <input type="hidden" name="action" value="places_filter">
                    <input type="hidden" name="category" value="<?= $e($optionValue) ?>">
                    <button type="submit" aria-pressed="<?= $isActiveFilter ? 'true' : 'false' ?>"><?= $e((string) $option['label']) ?></button>
                </form>
                <?php endforeach; ?>
            </nav>
            <?php endif; ?>

            <?php if ($visibleRows !== []): ?>
            <p class="places-summary" role="status">
                <?php if ($activeFilter !== ''): ?>
                Показано <?= count($visibleRows) ?> із <?= count($placesState['rows'] ?? []) ?>
                <?php else: ?>
                <?= $e(LimitOptions::label(count($visibleRows))) ?>
                <?php endif; ?>
            </p>
            <?php endif; ?>

            <?php if ($visibleRows === [] && $activeFilter !== ''): ?>
            <section class="places-filter-empty" role="status" data-filter-empty>
                <p>У цій категорії місць немає.</p>
                <form method="post" action="">
                    <input type="hidden" name="action" value="places_filter">
                    <input type="hidden" name="category" value="">
                    <button type="submit">Показати всі місця</button>
                </form>
            </section>
            <?php else: ?>
            <ul class="places-list">
                <?php foreach ($visibleRows as $row): ?>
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
                            <?php $rowCategory = (string) ($row['category'] ?? ''); ?>
                            <?php if ($rowCategory !== ''): ?>
                            <?php $rowTone = $categoryTone($rowCategory); ?>
                            <span class="place-category<?= $rowTone !== '' ? ' place-category--' . $rowTone : '' ?>"><?= $e($rowCategory) ?></span>
                            <?php endif; ?>
                            <?php if (($row['info'] ?? '') !== ''): ?>
                            <span class="place-info"><?= $e((string) $row['info']) ?></span>
                            <?php endif; ?>
                        </button>
                    </form>
                    <?php if ($isSelected): ?>
                    <section class="place-details" aria-labelledby="place-details-heading" data-place-details>
                        <h3 id="place-details-heading">Деталі місця</h3>
                        <p class="place-details-name"><?= $e((string) ($row['name'] ?? '')) ?></p>
                        <?php if (!empty($row['categories'])): ?>
                        <p class="place-details-row"><span class="place-details-label">Категорії:</span> <?= $e(implode(', ', $row['categories'])) ?></p>
                        <?php endif; ?>
                        <?php if (!empty($row['address_lines'])): ?>
                        <p class="place-details-row"><span class="place-details-label">Адреса:</span> <?= $e(implode(', ', $row['address_lines'])) ?></p>
                        <?php endif; ?>
                        <?php
                            $detailLat = $row['lat'] ?? null;
                            $detailLon = $row['lon'] ?? null;
                            $hasCoords = is_numeric($detailLat) && is_numeric($detailLon);
                        ?>
                        <?php if ($hasCoords): ?>
                        <p class="place-details-row place-details-coordinates"><span class="place-details-label">Координати:</span> <?= $e(number_format((float) $detailLat, 5, '.', '') . ', ' . number_format((float) $detailLon, 5, '.', '')) ?></p>
                        <?php endif; ?>
                    </section>
                    <?php endif; ?>
                </li>
                <?php endforeach; ?>
            </ul>
            <?php endif; ?>
            <?php else: ?>
            <?php $isError = ($placesState['status'] ?? '') === PlacesRequest::ERROR; ?>
            <section class="result <?= $isError ? 'result--error' : 'result--notice' ?>" role="<?= $isError ? 'alert' : 'status' ?>">
                <h3><?= $isError ? 'Помилка запиту місць' : 'Місць не знайдено' ?></h3>
                <p><?= $isError ? 'Не вдалося отримати місця. Спробуйте ще раз.' : 'Для обраного міста немає придатних місць.' ?></p>
                <form method="post" action="" data-places-form="retry" class="places-retry">
                    <input type="hidden" name="action" value="places_retry">
                    <?= $radiusControl() ?>
                    <?= $limitControl() ?>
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
        </div>
    </main>
    <script src="assets/app.js"></script>
</body>

</html>