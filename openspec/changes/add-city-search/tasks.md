# Tasks

## 1. Review gate and technical verification

- [x] 1.1 Record the Review defaults R1–R5 and L1 from `design.md` in the change review note; verify each entry is marked resolved with rationale before implementation starts
- [ ] 1.2 (Live API) Before enabling `live`, inspect real Geoapify Geocoding responses for Київ, Львів, Одеса, Варшава, Мюнхен with `type=city`; verify a note records the actual `result_type` values, whether `town` appears, alternative-name representation and ambiguous-match shape; if the value set differs from `city`, update filter and spec before enabling live
- [ ] 1.3 (Live API) Before enabling `live`, check spelling pairs Київ / Kyiv / Kiev, Львів / Lviv, München / Munich; verify a note records the resulting `place_id` for each pair; if they differ, escalate to Review instead of adding a local dictionary

## 2. Scaffolding, configuration and provider mode

- [x] 2.1 Create the PHP entrypoint plus the single search screen in HTML/CSS with minimal JavaScript; verify the expected files exist and `php -l` passes on every PHP file
- [ ] 2.2 (Live API) Document the Geoapify credential variable in `.env.example`, load it server-side only, and restrict the key by IP/referrer where hosting allows; verify no secret is present in tracked files or the staged diff
- [x] 2.3 Normalize input with `trim` and reject only an empty name with a hint; verify empty input shows the hint and sends no request. Default R1: no arbitrary 2-character minimum
- [x] 2.4 Add a tracked, non-secret `settings.php` with `DATA_PROVIDER=mock` as default and load it in `index.php` before any secret configuration; verify `tests/mock_boot_test.php` confirms mock boot includes neither `config.php` nor `.env` and performs no network call

## 3. Provider integration and result mapping

- [x] 3.1 Implement the server-side Geoapify request with the submitted name, `type=city` and `limit=8`; verify the request URL contains those parameters and a sample query returns a decoded result set. Existing `GeoapifyClient` is reused by `GeoapifyProvider` without rewrite
- [x] 3.2 Apply the `result_type` filter to both providers, hiding all other and unknown values; verify a mixed mock fixture containing a district, a county and an unknown type shows only valid cities in `tests/provider_contract_test.php`
- [x] 3.3 Map request failure or invalid payload to the request-error state with retry; verify a forced failure shows the error message and retry action
- [x] 3.4 Record the Free-plan quota/rate-limit constraints in implementation notes and issue one Geocoding request per submitted live search with no cache; verify no caching layer is introduced and retry creates a new request, while mock mode issues zero requests
- [x] 3.5 Define the `CityProvider` contract returning the shared `results[]` payload shape and implement `MockProvider` plus a thin `GeoapifyProvider` wrapper; verify `tests/provider_contract_test.php` reports identical field sets from both providers
- [x] 3.6 Add deterministic mock fixtures for one result, several same-named cities, an empty result set and a provider error; verify each fixture reaches its expected state in `tests/provider_contract_test.php`

## 4. UI states, attribution and handoff

- [x] 4.1 Show a loading indication on submit; verify it is visible while the request is pending
- [x] 4.2 Render the only valid match as the chosen city; verify the single-result mock fixture produces no disambiguation list
- [x] 4.3 Render all valid matches returned within `limit=8` as a selectable list with country or region when provided; verify the user can choose one
- [x] 4.4 Render the `Powered by Geoapify` follow-link and `datasource.attribution` near live-mode results; verify both are visible when live results are shown
- [x] 4.5 Render the not-found message with retry when no valid city remains; verify an empty valid result shows the state and activating retry re-submits the original name with loading
- [x] 4.6 Render the request-error message with retry when the active provider fails; verify a failed request shows the state and activating retry re-submits the original name with loading
- [x] 4.7 Keep the selected provider result available to the next step without another city lookup; verify the selection is retained and no second geocoding request is sent
- [x] 4.8 Show a visible «Демо-дані» badge whenever mock-mode results are displayed and omit the Geoapify link there; verify the badge/link combination is correct in each mode
- [x] 4.9 Ensure a live provider error is never replaced by mock data; verify a forced `GeoapifyProvider` failure reaches the request-error state in `tests/provider_contract_test.php`

## 5. Integration checks

- [x] 5.1 Walk every scenario in `specs/city-search/spec.md` against mock fixtures without secrets; verify each state end to end, including the demo label and retry
- [x] 5.2 Run `php -l` on all PHP files and check `git status`; verify clean syntax output and that only intended files appear in the working tree/staged diff
- [ ] 5.3 (Live API) Walk every scenario in `specs/city-search/spec.md` against real Geoapify responses for the Ukraine + Europe test set after 1.2 and 1.3 are complete; verify each state end to end, including Geoapify attribution and retry

## Workflow follow-up

- Complete the mock-mode tasks and review them before enabling `live`.
- Keep tasks 1.2, 1.3, 2.2 and 5.3 open until a valid key and verified responses exist; do not switch `DATA_PROVIDER=live` before then.
- Apply is a separate decision; this update changed planning artifacts only.
- Archive the change after the project's review requirements are satisfied.
- Verify the archived result.
