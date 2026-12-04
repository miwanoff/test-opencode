# HANDOFF

## Поточний стан (перевірено 2026-11-29)

Активних OpenSpec change немає. Change `add-interesting-places` заархівовано: `openspec/changes/archive/2026-11-29-add-interesting-places/` (схема `spec-driven`, **17/17 tasks**). Delta `places-list` синхронізовано в нову main spec `openspec/specs/places-list/spec.md`. `DATA_PROVIDER` у tracked-файлах лишається `mock`; `config.php`/`.env` агентом не читались, реальний ключ не використовувався.

Наступна функція реалізована: вибір міста → явна POST-дія «Показати місця» → список місць → вибір рядка. Live-шлях має власний Places-клієнт/адаптер і завершену верифікацію; перемикання на `live` — окреме рішення власника.

Owner надав реальні UI-результати для п’яти міст; фактичні поля, категорії, покриття, атрибуція й квотні спостереження зафіксовані в архівній нотатці `openspec/changes/archive/2026-11-29-add-interesting-places/live-verification.md`. Зміни дефолтів не потрібні.

## Прийняті рішення

- Один несекретний перемикач `DATA_PROVIDER` для міст і місць; окремого `PLACES_PROVIDER` немає.
- Спільний payload `['results' => ...]`; GeoJSON `features` нормалізуються в `results` клієнтом.
- Стан places живе в `$_SESSION['city_search']['places']` і скидається на будь-якому пошуку/виборі міста.
- Помилка провайдера завжди дає стан `error` із retry; фікстури ніколи не підміняють live-відповідь.
- Атрибуція окрема для places: mock → «Демо-дані» без посилання Geoapify; live → `Powered by Geoapify` + `datasource.attribution`.
- Запит і вибір рядка — server-side POST; клієнтський JS лише показує loading і блокує кнопку, без `fetch`.

## Перевірки

- Рев’ю завершено: знайдені невідповідності усунено. `settings.php` лишається `mock`, `README.md` оновлено під places-крок і фактичні тести.
- `php -l` для всіх 27 PHP-файлів: без помилок.
- Усі 8 автоматичних `tests/*_test.php`: PASS, включно з `places_mock_test.php`, `places_live_contract_test.php`, `places_flow_test.php`.
- `openspec validate --all --strict`: 2 passed, 0 failed ( specs `city-search` і `places-list`).
- Apply CLI до архівації: 17/17, `state: all_done`; після архівації `openspec list --json`: активних change немає.
- Main spec `places-list`: 11 requirements і 22 scenarios, назви такі самі як у delta; delta-заголовків немає.
- Архів зберіг proposal, delta spec, design, tasks, live-verification і `.openspec.yaml`.
- `git diff --check`: лише попередження CRLF, без whitespace-помилок.
- `git status --short`: лише очікувані файли реалізації, архіву й main spec; коміт і `git push` не виконувались.
- Ручні скрипти `tests/geoapify_integration.php` і `tests/config_diagnostic.php` не запускались, бо вони читають локальну конфігурацію/`.env`.

## Наступний крок

Блокерів і подальших OpenSpec-кроків немає. Архівація й повторна перевірка виконані. Коміт — окреме рішення власника; `git push` — ще окреме рішення і без нього не виконувати.
