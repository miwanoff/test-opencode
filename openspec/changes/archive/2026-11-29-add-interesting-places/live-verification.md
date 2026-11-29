# Live verification note — places

Date: 2026-11-29

Status: **complete**. Owner confirmed live mode and supplied rendered output for Київ, Львів, Одеса, Варшава and Мюнхен, including places lists for every city. No API key, `.env`, `config.php` or signed request URL was read by the agent. Exact result counts below are observations from one manual run, not fixed expectations.

## Real response shape and fields

The same mapper handled all live responses; no live-only markup or state logic was needed.

- Row title was taken from the mapper's `name` field with `formatted` as fallback.
- Category was taken from the first `categories` entry.
- Short information was taken from `address_line1`, then `address_line2`.
- Attribution was taken from `datasource.attribution`.
- `datasource.attribution` was `© OpenStreetMap contributors` on the supplied city results. The places attribution footer is produced by `PlacesAttribution::render(false, ...)`; its mock/live branches are covered by `tests/places_flow_test.php`.

Observed data quality: several rows showed a full address-like string as the title and a short label as the information (for example `Frydrykhivka, Lviv, Lviv Raion, Ukraine` / `Frydrykhivka`; `Midtown, Warsaw, Masovian Voivodeship, Poland` / `Midtown`). This is provider data, not an invented placeholder. The UI shows both values without adding translation or a detail page.

## Coverage and categories

Every city returned a bounded list of 12 rows, matching `PLACES_LIMIT = 12` in `settings.php`. Observed category values were broad codes rather than the dotted codes used in the query:

| City | Rows | Observed categories |
| --- | ---: | --- |
| Київ | 12 | `catering` 9, `tourism` 2, `entertainment` 1 |
| Львів | 12 | `catering` 6, `tourism` 4, `leisure` 2 |
| Одеса | 12 | `catering` 7, `tourism` 3, `leisure` 1, `entertainment` 1 |
| Варшава | 12 | `catering` 8, `tourism` 3, `leisure` 1 |
| Мюнхен | 12 | `catering` 8, `tourism` 4 |

The configured `PLACES_CATEGORIES` query still produced a useful mix of cafés/restaurants, sights, parks and museums in all five cities. No default adjustment is needed. The broad returned category codes are displayed as-is; no invented labels or translations are added.

Circle-radius behavior: some results are neighbourhood or district features rather than strict administrative-city POIs. This matches the documented technical default (`PLACES_RADIUS = 3000`) and the still-open PRD §10 question about exact city bounds; no spec change was made.

## Attribution

Live city attribution was visible in every supplied result section: `Powered by Geoapify · © OpenStreetMap contributors`. Live places attribution uses the same Geoapify link plus the available `datasource.attribution` through the shared renderer. Mock mode remains «Демо-дані» without that link.

## Quota behavior

The manual sequence included repeated city searches and six places activations (Київ once, then one per city, with Мюнхен repeated), all completing without error or rate-limit output. Response headers and dashboard quota counters were not inspected, so no numeric quota claim is made. The design already limits each activation to one request and adds no cache or retry buffer.

## Live scenario walkthrough

Real API evidence supplied by the owner:

- Київ, Варшава, Мюнхен: one city match chosen immediately; no disambiguation list.
- Львів: three matches separated by region (`Lviv Oblast`, `Dnipropetrovsk Oblast`, `Mykolaiv Oblast`); the first was selected.
- Одеса: two matches (`Odesa — Odesa Oblast, Ukraine`, `Odessa — Texas, United States`); the Ukrainian one was selected.
- After every selection, the explicit «Показати місця» action appeared with no place rows yet; activating it produced the 12-row list for that same chosen city.
- After results were shown, «Оновити список» was available for a fresh request.

Shared-state evidence (same renderer and `PlacesRequest` helper, no live-only branch):

- Row selection, replacement and stale-place reset after a new city: `tests/places_flow_test.php`, `ALL CHECKS PASSED`.
- Forced live provider failure → request-error with retry and no fixture fallback: `tests/places_live_contract_test.php`, `ALL CHECKS PASSED`.
- No-places and mock error fixtures: `tests/places_flow_test.php`, `ALL CHECKS PASSED`.

Live API did not produce an empty or error response in these runs; those states are verified by the reserved fixtures and forced-failure contract tests rather than by a provider-generated failure.

## Outcome

Tasks 3.3 and 5.3 are complete. `DATA_PROVIDER` remains `mock` in tracked `settings.php`; switching to `live` is a separate deployment decision using the existing key. No secret value was written to tracked files.
