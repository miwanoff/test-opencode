# Tasks

## 1. Count model and state

- [x] 1.1 Add `PLACES_LIMIT_OPTIONS` to `settings.php` next to the existing default, plus a pure `LimitOptions` helper for labels and resolving a posted value against the options with a fallback; verify with focused checks for every offered value, a non-offered value, a missing value and a default that is absent from the options.
- [x] 1.2 Add a `limit` key to the places state: set it in `initial()`, `error()` and `perform()`, keep the attempted count on a failed request and reset to the configured default on a new city; verify refresh keeps the last count, error retry reuses it, a new city resets it, and a successful request still clears selection and filter.

## 2. Provider query

- [x] 2.1 Extend the places-provider contract and both implementations with an optional request count; the live adapter SHALL pass it into the query limit, while the mock SHALL accept and ignore it; verify the captured live request uses the override, omitting it keeps the settings default, and the mock suite still makes no network call.

## 3. Controls, lifecycle and documentation

- [x] 3.1 Render a labelled count selector next to the radius control inside the request, refresh and retry forms, showing the current count or the default in the idle state with 12/30/50 labels; verify `tests/places_flow_test.php` shows the selector with the default selected and that changing only the value submits nothing.
- [x] 3.2 Wire the posted count through request, refresh and retry, ignoring unoffered values; verify flow checks that a chosen count is stored and rendered, refresh keeps it, a new city resets it, and a re-request with another count clears selection, details and the category filter.
- [x] 3.3 Style the count control consistently with the places forms; update `README.md` and `AGENTS.md` to describe the selector and the selectable count; verify the texts match the implemented behavior and `assets/app.js` still contains no `fetch`.

## 4. Integration verification

- [x] 4.1 Run `php -l` for every changed PHP file and all eight fixture suites; verify no syntax errors and zero failures.
- [x] 4.2 Run `openspec validate add-result-limit-selector --strict`; verify the change passes validation.
- [x] 4.3 Run an opt-in live check with 12 and 50 for one city; verify each explicit action makes one request, the limit appears in the request path, and no key or payload is printed.

## Workflow follow-up

- Archive `add-radius-selector` before archiving this change; both touch the same files and state.
- Update `HANDOFF.md` if the session ends before this change is archived.
- Archive the change after implementation and review are complete.
