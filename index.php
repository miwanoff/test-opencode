<?php

declare(strict_types=1);

// Never let PHP render a default error page: it exposes stack traces and paths.
ini_set('display_errors', '0');

require_once __DIR__ . '/lib/ConfigException.php';
require_once __DIR__ . '/lib/CityProvider.php';
require_once __DIR__ . '/lib/GeoapifyProvider.php';
require_once __DIR__ . '/lib/MockProvider.php';
require_once __DIR__ . '/lib/CitySearch.php';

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
    } elseif ($dataProvider === 'live') {
        $config = require __DIR__ . '/config.php';
        $provider = new GeoapifyProvider($config);
    } else {
        throw new ConfigException('INVALID_KEY:DATA_PROVIDER');
    }
} catch (ConfigException $e) {
    error_log('CITY_GUIDE_CONFIG: ' . $e->getMessage());
    $renderUnavailable();
    exit;
}

session_start();

$name = '';
$state = 'idle';
$candidates = [];
$chosen = null;
$dataSourceAttribution = '';
$message = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $action = (string) ($_POST['action'] ?? 'search');

    if ($action === 'select') {
        $placeId = (string) ($_POST['place_id'] ?? '');
        $stored = isset($_SESSION['city_search']) && is_array($_SESSION['city_search'])
            ? $_SESSION['city_search']
            : [];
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
    </main>
    <script src="assets/app.js"></script>
</body>

</html>