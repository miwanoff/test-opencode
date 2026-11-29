# Tasks

## 1. Contract and configuration groundwork

- [x] 1.1 Define the shared places-provider contract returning a Geoapify-shaped `results` payload and accepting the chosen city row; verify the interface file exists, the failure behavior is documented, and `php -l` passes on it
- [x] 1.2 Extend `ConfigLoader`/`config.php` with an optional non-secret `GEOAPIFY_PLACES_URL` that defaults to the official endpoint, and document the variable name only in `.env.example`; verify `tests/config_loader_test.php` passes both with the key absent and with a custom HTTPS URL, and prints no secret value
- [x] 1.3 Add bounded, non-secret places-query defaults to `settings.php` and keep `DATA_PROVIDER=mock`; verify `tests/mock_boot_test.php` still reports mock boot with neither `config.php` nor `.env` loaded

## 2. Mock-first provider and mapping

- [x] 2.1 Implement `MockPlaceProvider` with deterministic fixtures for a normal list, a sparse row, an empty list and a provider error, using the shared payload shape; verify a contract test reports identical field sets from mock and live-shaped fixtures
- [x] 2.2 Implement a pure mapping helper that converts plain rows or GeoJSON `properties` into display rows and extracts available `datasource.attribution`; verify tests cover complete rows, sparse rows and attribution extraction
- [x] 2.3 Add a mock places test that blocks `http`/`https` wrappers and exercises every reserved fixture; verify all states are reached with zero network attempts and no secret configuration

## 3. Live adapter and verification (not enabled by default)

- [x] 3.1 Implement the Geoapify Places client/provider with a transport seam, one request per activation, a bounded area from the chosen city coordinates, the initial categories and result limit, and value-free error messages; verify a fake-transport test asserts `circle`/categories/limit parameters and that no credential appears in public request parameters
- [x] 3.2 Verify a forced live provider failure reaches the request-error state with retry and is never replaced by fixtures; verify the contract test covers this case
- [x] 3.3 (Live API) Before enabling `live`, inspect real Places responses for Київ, Львів, Одеса, Варшава and Мюнхен; verify a note records the actual field names, categories, coverage, attribution and quota behavior, and record any default adjustments or escalation needed without changing `places-list` requirements

## 4. UI, session state and attribution

- [x] 4.1 Wire POST actions for requesting, retrying and selecting places into `index.php`, reusing the stored chosen city and resetting the places subarray on every city search/selection; verify no second geocoding request is sent and stale places are not shown for a new city
- [x] 4.2 Render one row per place with its name plus category and short information when provided; verify complete and sparse fixtures produce the expected markup with no invented placeholders
- [x] 4.3 Render loading, no-places, request-error with retry, and a visibly selected row; verify each state end to end against mock fixtures, including a second selection replacing the first
- [x] 4.4 Render mode-aware attribution near places results; verify mock shows «Демо-дані» without the Geoapify link, and live shows `Powered by Geoapify` plus available `datasource.attribution`
- [x] 4.5 Generalize `assets/app.js` so places forms reveal the loading indicator and disable the submit button without client-side fetching; verify the behavior on submit and that no `fetch` call was introduced

## 5. Integration checks

- [x] 5.1 Walk every scenario in `specs/places-list/spec.md` against mock fixtures without secrets; verify each state passes, including scoping to the chosen city and row selection
- [x] 5.2 Run `php -l` on all PHP files, run the available tests, and check `git status`; verify clean syntax output, passing tests, `openspec validate --all --strict` success, and only intended files in the working tree
- [x] 5.3 (Live API) Walk every scenario in `specs/places-list/spec.md` against real Geoapify Places responses for the Ukraine + Europe test set after 3.3; verify each state end to end, including attribution and retry

## Workflow follow-up

- Keep tasks 3.3 and 5.3 open until a valid key and verified responses exist; do not switch `DATA_PROVIDER=live` before then.
- Apply is a separate decision; this change currently contains planning artifacts only.
- Archive the change after the project's review requirements are satisfied, then verify the archived result.
