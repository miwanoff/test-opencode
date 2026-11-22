# Tasks

## 1. Review gate and technical verification

- [ ] 1.1 Record the Review defaults R1–R5 and L1 from `design.md` in the change review note; verify each entry is marked resolved with rationale before implementation starts
- [ ] 1.2 Before task 3.2, inspect real Geoapify Geocoding responses for Київ, Львів, Одеса, Варшава, Мюнхен with `type=city`; verify a note records the actual `result_type` values, whether `town` appears, alternative-name representation and ambiguous-match shape. Expected: a confirmed value set for the filter; if it differs from `city`, update the filter and spec before 3.2
- [ ] 1.3 Before task 4.2, check spelling pairs Київ / Kyiv / Kiev, Львів / Lviv, München / Munich; verify a note records the resulting `place_id` for each pair. Expected: same `place_id` for equivalent spellings; if not, escalate to Review instead of adding a local dictionary

## 2. Scaffolding and configuration

- [ ] 2.1 Create the PHP entrypoint plus the single search screen in HTML/CSS with minimal JavaScript; verify the expected files exist and `php -l` passes on every PHP file
- [ ] 2.2 Document the Geoapify credential variable in `.env.example`, load it server-side only, and restrict the key by IP/referrer where hosting allows; verify no secret is present in tracked files or the staged diff
- [ ] 2.3 Normalize input with `trim` and reject only an empty name with a hint; verify empty input shows the hint and sends no request. Default R1: no arbitrary 2-character minimum

## 3. Provider integration and result mapping

- [ ] 3.1 Implement the server-side Geoapify request with the submitted name, `type=city` and `limit=8`; verify the request URL contains those parameters and a sample query returns a decoded result set
- [ ] 3.2 Apply the `result_type` filter confirmed by task 1.2, hiding all other and unknown values; verify a captured sample containing a district, a county and an unknown type shows only valid cities
- [ ] 3.3 Map request failure or invalid payload to the request-error state with retry; verify a forced failure shows the error message and retry action
- [ ] 3.4 Record the Free-plan quota/rate-limit constraints in implementation notes and issue one Geocoding request per submitted search with no cache; verify no caching layer is introduced and retry creates a new request

## 4. UI states, attribution and handoff

- [ ] 4.1 Show a loading indication on submit; verify it is visible while the request is pending
- [ ] 4.2 Render the only valid match as the chosen city; verify no disambiguation list appears
- [ ] 4.3 Render all valid matches returned within `limit=8` as a selectable list with country or region when provided; verify the user can choose one
- [ ] 4.4 Render the `Powered by Geoapify` follow-link and `datasource.attribution` near the results; verify both are visible when results are shown
- [ ] 4.5 Render the not-found message with retry when no valid city remains; verify an empty valid result shows the state and activating retry re-submits the original name with loading
- [ ] 4.6 Render the request-error message with retry when Geoapify fails; verify a failed request shows the state and activating retry re-submits the original name with loading
- [ ] 4.7 Keep the selected Geoapify result available to the next step without another city lookup; verify the selection is retained and no second geocoding request is sent

## 5. Integration checks

- [ ] 5.1 Walk every scenario in `specs/city-search/spec.md` against the Ukraine + Europe test set; verify each scenario is observed end to end, including attribution and retry
- [ ] 5.2 Run `php -l` on all PHP files and check `git status`; verify clean syntax output and that only intended files appear in the working tree/staged diff

## Workflow follow-up

- Archive the change after the project's review requirements are satisfied.
- Verify the archived result.
