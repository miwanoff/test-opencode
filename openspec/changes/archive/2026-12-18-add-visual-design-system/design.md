# Design

## Context

See `proposal.md` — Why. Візуальна специфікація вже затверджена в `DESIGN.md`; власник погодив self-hosted `Onest`. Поточний застосунок — серверний PHP без збірки, один `assets/style.css` і невеликий `assets/app.js`. У робочому дереві вже є незакомічені зміни в `index.php`, `assets/style.css`, `assets/app.js` (доступність, стани, `places-summary`); їх не можна відкочувати або змішувати з відмовою від потрібних хуків.

Обмеження:

- Поведінка, POST-форми, `action`, сесійні стани, API-контракти й тексти помилок не змінюються.
- Фікстурні тести перевіряють точні фрагменти розмітки: `class="place-details"`, `class="places-list"`, `class="place-row is-selected"`, `<button type="submit" aria-pressed="true">Кафе</button>`, `data-place-id`, `data-category-filter`, `data-places-form`, `data-place-details`, `data-filter-empty`, `id="loading"`, `data-demo-badge`. Ці рядки мають залишитися незмінними.
- Нових залежностей, крім погодженого шрифту, немає; CDN і збірники не використовуються.

## Goals / Non-Goals

**Goals:**

- Перенести токени, сітку, типографіку, палітру й правила компонентів із `DESIGN.md` у робочий інтерфейс.
- Підключити `Onest` self-hosted (variable `woff2`, 400–800, кириличні та латинські субсети) з системним fallback.
- Зберегти всі наявні хуки розмітки й поведінку; пройти `php -l` і всі 8 фікстурних тестів.
- Забезпечити адаптивність від 320 px до широкого десктопа, видимий фокус, контраст і `prefers-reduced-motion`.

**Non-Goals:**

- Не змінювати `PRD.md`, OpenSpec-специфікації, PHP-логіку станів, провайдери, `settings.php` чи контракти.
- Не додавати карту, фото, рейтинги, навігацію, логін, нові фільтри або клієнтські запити.
- Не вводити CSS-препроцесори, bundler, npm чи нові JS-бібліотеки.
- Не переписувати `assets/app.js`, якщо наявні селектори й поведінка сумісні з новою розміткою.

## Decisions

### 1. Один `assets/style.css` на нативному CSS із токенами з `DESIGN.md`

Замінюємо поточні стилі повністю, зберігаючи публічні класи-хуки. Токени оголошуємо в `:root` з `DESIGN.md` (кольори, типографіка, відступи, радіуси, тіні, каркас) і використовуємо mobile-first медіазапити `640px` і `1024px`.

- **Чому:** проєкт без збірки; один файл простіше підтримувати й кешувати (`?v=filemtime` уже є в `index.php`).
- **Альтернатива:** кілька CSS-файлів або preprocessor — зайва складність для поточного обсягу.

### 2. Self-hosted `Onest` як variable woff2

Додаємо `assets/fonts/` із variable `Onest` (вага 400–800, `font-style: normal`) для субсетів `cyrillic-ext`, `cyrillic`, `latin-ext`, `latin` та `OFL.txt` (SIL OFL 1.1, Copyright 2021 The Onest Project Authors) з офіційного джерела Google Fonts / `google/fonts`. `@font-face` — у `assets/style.css`, `font-display: swap`, `unicode-range` для кожного субсета; у стеку `--font-sans`: `"Onest", "Segoe UI", system-ui, -apple-system, "Helvetica Neue", Arial, sans-serif`.

- **Чому:** кирилиця + латиниця (назви місць від провайдера можуть мати латинські діакритики), без зовнішніх запитів і без залежності від CDN.
- **Альтернатива:** статичні 5 файлів (400/500/600/700/800) — важче кешувати; variable один файл на субсет. Fallback `Segoe UI` лишається для offline/збоїв завантаження.
- **Ліцензія:** `OFL.txt` лежить поруч із шрифтами; файли не модифікуємо.

### 3. Мінімальні зміни в `index.php`

- Додаємо `<header class="topbar">` усередині `<main class="page page--guide">` перед `.masthead`: бренд `City Guide` (не заголовок), праворуч — статус обраного міста (якщо `$chosen !== null`) і бейдж `Демо-дані` (якщо `$isMock`). Бейдж переносимо з masthead у topbar, щоб не дублювати; `data-demo-badge` і текст `Демо-дані` зберігаються.
- H1 у masthead стає дворядковим у стилі референсу: `Знайдіть` (ink) + `місто` (синій акцент), без зміни сенсу задачі. Бренд у topbar не дублює H1.
- У `.search-form` додаємо обгортку `.search-bar` навколо `input` і `button`; `<label>`, hidden `action`, `id="city"`, `data-city-search` і `aria-*` не змінюються.
- Для відомих категорій у списку місць можна додати модифікатор `.place-category--<tone>` (лише коли категорія є; sparse-рядок і далі не містить `place-category`). Фільтри-кнопки не обгортаємо додатковими елементами й не змінюємо їхню розмітку, щоб не порушити точні перевірки.
- Резервна сторінка `$renderUnavailable` лишається сумісною зі стилями `.page` і `.result--error` без topbar/сітки.

**Альтернатива:** залишити H1 `City Guide` і не додавати topbar — втрачається композиція референсу й з'являється дублювання бренду. Обраний варіант ближчий до `DESIGN.md`.

### 4. Сітка без додаткової обгортки

`.page--guide` стає CSS Grid: на десктопі 12 колонок із gap 24 px; `.topbar` займає `1 / -1`; `.masthead` — `1 / 6`; `.workspace` — `6 / 13`. У стані `page--guide--intro` workspace прихований, masthead займає `1 / 8` із `max-width: 38rem`. На tablet/mobile — одна колонка. `.page` має `overflow: clip` (не `hidden`), щоб не ламати `position: sticky` для masthead на десктопі.

**Чому:** мінімум змін у PHP-розмітці; зберігаються прямі нащадки `<main>`.

### 5. Збереження контрактів і доступності

- Не змінюємо `id`, `name`, `value`, `action`, `data-*`, `aria-pressed`, `aria-invalid`, `role`, порядок форм і кнопок.
- Фокус: `outline: 3px solid var(--c-blue); outline-offset: 3px`; для синіх заливок — контрастне кільце з білим проміжком.
- Мінімум 12 px для тексту, 44 px для цілей на мобільному, `prefers-reduced-motion` вимикає переходи/анімації.
- Довгі українські назви переносяться; ніяких фіксованих висот для текстових кнопок.

## Risks / Trade-offs

- **[Точні рядки в тестах]** → Зберегти перелічені в Context класи/атрибути без змін; після кожного етапу запускати `places_flow_test.php` та решту фікстурних suite.
- **[Регресія станів через повну заміну CSS]** → Перевірити всі стани `mock` (`idle`, `invalid`, `not_found`, `error`, `single`, `multiple`, `selected`, `places idle/ready/empty/error`, вибраний рядок, порожній фільтр) на 320/768/1024/1440 px.
- **[Шрифт не завантажився / відсутній глиф]** → Fallback-стек `Segoe UI, system-ui, sans-serif`; субсети `cyrillic`, `latin`, `latin-ext`; `font-display: swap`; перевірити `@font-face` і шляхи у браузері.
- **[Конфлікт із наявними незакоміченими змінами]** → Не відкочувати `index.php`, `style.css`, `app.js`; вносити правки поверх і перевіряти `git diff`, щоб зберегти `aria-*`, `places-summary`, `pageshow`-логіку.
- **[Sticky + заокруглений аркуш]** → Не ставити `overflow: hidden` на `.page`; використовувати `overflow: clip`, а на mobile/tablet sticky вимкнений.
- **[Довгі назви міст/місць у вузьких колонках]** → `min-width: 0`, `overflow-wrap: anywhere` для довгих слів, тестування на довгій назві з `mock:multiple`.

## Migration Plan

1. Додати `assets/fonts/` (`Onest` variable woff2 + `OFL.txt`) і `@font-face`.
2. Оновити розмітку `index.php` (topbar, H1, `.search-bar`, модифікатори категорій) без зміни логіки.
3. Замінити `assets/style.css` на токени й компоненти з `DESIGN.md`.
4. Перевірити `php -l` для змінених PHP-файлів і прогнати 8 фікстурних тестів.
5. Пройти стани `mock` у браузері на 320/768/1024/1440 px, перевірити фокус і `prefers-reduced-motion`.
6. Відкат: повернути зміни в `index.php`, `assets/style.css`, `assets/fonts/` (без відкату наявних незакомічених змін, якщо вони не стосуються change). Міграцій БД/API немає.
