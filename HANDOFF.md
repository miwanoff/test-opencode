# HANDOFF

## Поточний стан (перевірено 2026-12-13)

Активних OpenSpec changes немає. Усі три завершені changes заархівовані:

- `openspec/changes/archive/2026-12-12-add-category-filter/` — 10/10;
- `openspec/changes/archive/2026-12-12-add-radius-selector/` — 9/9;
- `openspec/changes/archive/2026-12-12-add-result-limit-selector/` — 9/9.

Delta усіх трьох синхронізовані в `openspec/specs/places-list/spec.md` (19 requirements). `openspec validate --all --strict` — 2 passed, 0 failed.

Реалізовано категорійний фільтр, селектор радіуса (1 / 3 / 5 / 10 км, типовий 3 км) і селектор кількості місць (12 / 30 / 50, типовий 30). Кожен селектор не робить запиту сам по собі; новий список очищає вибір, деталі й категорійний фільтр.

## Прийняті рішення

- Радіус і кількість місць — опційні параметри `PlaceProvider::search(array $city, ?int $radiusMeters = null, ?int $limit = null)`.
- Опції й типові значення — в несекретному `settings.php` (`PLACES_RADIUS_OPTIONS`, `PLACES_LIMIT_OPTIONS`).
- Непередбачені значення ігноруються й не потрапляють в API; live передає їх у `circle` і `limit`, mock приймає й ігнорує.
- Стан місць зберігає `radius` і `limit`; помилка зберігає спробувані значення, refresh повторює поточні, нове місто скидає до типових.
- Для тестів є несекретний seam `CITY_GUIDE_DATA_PROVIDER_OVERRIDE`, тому flow-тести офлайн незалежно від `DATA_PROVIDER`.

## Перевірки (фактичні)

- `php -l` для всіх PHP-файлів — без помилок (повторно 2026-12-13).
- Усі 8 фікстурних suites — `ALL CHECKS PASSED`, 0 failures; `mock_boot_test.php` при `live` друкує `SKIP`.
- `openspec validate --all --strict` — 2 passed, 0 failed.
- Opt-in live: `php tests/geoapify_live_smoke.php --live --limits` — Geocoding ok, Places 30, ліміт 12 → 12 результатів, ліміт 50 → 50, `LIVE_SMOKE: PASS`; ключ/URL/payload не друкувалися.
- Раніше opt-in live з `--radii`: 1 км і 10 км — ok.

## Наступний крок

Незавершеної роботи немає. `git push` — лише за окремим рішенням власника.

## Важливий контекст

- Останній змістовний коміт — `0024350 Add places category filter and result selectors`; робоче дерево чисте.
- Коміт містить реалізацію, тести, оновлену main spec і три OpenSpec-архіви `2026-12-12-*`.
- У Git `settings.php` зараз `DATA_PROVIDER = live`; для офлайн-демо потрібно повернути `mock`.
- `tests/mock_boot_test.php` при `live` друкує `SKIP` і завершується успішно.
- Локальні `.agents/skills/frontend-design/`, `skills-lock.json` і `assets/design-example.jpeg` навмисно ignored і не входять до коміту.
- Блокерів немає.
