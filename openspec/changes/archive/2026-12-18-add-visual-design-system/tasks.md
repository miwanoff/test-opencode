# Tasks

## 1. Self-hosted шрифт Onest

- [x] 1.1 Додати в `assets/fonts/` variable `Onest` (`woff2`, вага 400–800, субсети `cyrillic-ext`, `cyrillic`, `latin-ext`, `latin`) та `OFL.txt`; перевірити, що всі файли існують, не порожні й `OFL.txt` містить SIL Open Font License 1.1.
- [x] 1.2 Оновити `DESIGN.md` §4.1 фактичними шляхами файлів, переліком субсетів і посиланням на `assets/fonts/OFL.txt`; перевірити, що назви файлів у документі збігаються з реальними в `assets/fonts/`.

## 2. Розмітка оболонки й пошуку

- [x] 2.1 Додати в `index.php` `<header class="topbar">` із брендом `City Guide`, статусом обраного міста (коли `$chosen !== null`) і бейджем `Демо-дані` (перенести з masthead, зберегти `data-demo-badge`); перевірити `php -l index.php` і що в mock-рендері бейдж присутній рівно один раз.
- [x] 2.2 Зробити H1 дворядковим (`Знайдіть` + акцентне `місто`) і додати обгортку `.search-bar` навколо `input` і `button` у `.search-form`, не змінюючи `id="city"`, `name`, hidden `action`, `data-city-search`, `aria-*`; перевірити `php -l index.php` і наявність цих атрибутів у джерелі.
- [x] 2.3 Додати модифікатори `.place-category--<tone>` для відомих категорій у списку місць, не змінюючи `class="place-row"`, `class="place-row is-selected"`, `class="place-details"`, `class="places-list"`, `data-place-id`, `data-places-form` і точну розмітку кнопок фільтра; перевірити `php -l index.php` і проходження `php tests/places_flow_test.php`.

## 3. Візуальна система в `assets/style.css`

- [x] 3.1 Замінити `:root` і базові стилі на токени з `DESIGN.md` (`@font-face` Onest, кольори, типографіка, відступи, радіуси, тіні, mobile-first каркас сцени/аркуша 640/1024 px, 12-колонкова сітка 5/7, topbar, focus-visible, `prefers-reduced-motion`); перевірити, що в `assets/style.css` немає старих змінних `--paper`, `--teal`, `--font-display` і serif-стеку, а локальний сервер віддає CSS і шрифти з кодом 200.
- [x] 3.2 Переверстати masthead, H1, lead, `.search-form`/`.search-bar`, `.badge`, кнопки, поля/select, `.result`-варіанти, `.message`, `.cities`, `.loading` і `.attribution` за правилами `DESIGN.md`; перевірити рендер станів `idle`, `invalid`, `not_found`, `error`, `single`, `multiple` у mock і відсутність візуальних регресій на 320/768/1024 px.
- [x] 3.3 Переверстати `.places`, форми `[data-places-form]`, `.places-filters`, `.places-summary`, `.places-filter-empty`, `.places-list`/`.place-row`, `.place-category`, `.place-details` за `DESIGN.md` (без пунктирної лінії, товстих лівих смуг і важких тіней); перевірити `php tests/places_flow_test.php` і що активний фільтр, вибраний рядок та деталі візуально відрізняються на mock-станах `ready`, `empty`, `error`, `is-selected`, порожній фільтр.
- [x] 3.4 Довести адаптивність і доступність: відсутність горизонтального скролу на 320 px, цілі ≥ 44 px на mobile, читабельність довгих назв, контраст токенів, видимий фокус на всіх інтерактивних елементах, `sticky` лише на десктопі; перевірити через headless-скриншоти або браузерні заміри на 320/768/1024/1440 px і `prefers-reduced-motion: reduce`.

## 4. Інтеграційна перевірка

- [x] 4.1 Прогнати `php -l` для всіх PHP-файлів і всі 8 фікстурних suite (`city_search_test.php`, `config_loader_test.php`, `mock_boot_test.php`, `provider_contract_test.php`, `live_recovery_test.php`, `places_mock_test.php`, `places_live_contract_test.php`, `places_flow_test.php`); перевірити, що всі завершуються з кодом 0 і `ALL CHECKS PASSED` (де очікується), без мережі й `.env`.
- [x] 4.2 Пройти повний mock-сценарій у браузері/headless: пошук міста, уточнення, вибір міста, показ місць, зміна радіуса/ліміту, фільтр, порожній фільтр, вибір місця, деталі, помилка; перевірити відсутність зламаних станів, завантаження шрифту Onest, видиму атрибуцію й відсутність секретів/зовнішніх запитів у mock.
- [x] 4.3 Перевірити `git diff --check` і `openspec validate add-visual-design-system --strict`; переконатися, що всі артефакти change валідні, а зміни не торкаються `PRD.md`, `settings.php`, провайдерів і контрактів.

## Workflow follow-up

- Заархівувати change через `openspec archive add-visual-design-system` після підтвердження результатів власником.
- `git push` — лише за окремим рішенням власника.
