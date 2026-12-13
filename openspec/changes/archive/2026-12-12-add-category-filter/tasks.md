# Tasks

## 1. Category filter model

- [x] 1.1 Add a pure helper that builds filter options from `PLACES_CATEGORIES` with Ukrainian labels (raw-value fallback) and matches a row category against a filter value, including subcategories and case differences; verify with focused checks for exact, subcategory, case-insensitive and non-matching values.
- [x] 1.2 Extend the places state with a `filter` key defaulting to unfiltered in `initial()`, `error()` and `perform()`; verify that a fresh request and a city change reset it.
- [x] 1.3 Add a filter state transition that accepts only offered categories, sets the active filter, and clears the selection when the selected row no longer matches; verify matching selection stays, excluded selection clears and an unknown category is ignored.

## 2. Filter controls and list rendering

- [x] 2.1 Render filter controls before the rows: "Усі" plus the configured categories, with the active option exposing `aria-pressed="true"`; verify `tests/places_flow_test.php` shows the controls after a places request without any provider call.
- [x] 2.2 Render only the rows matching the active filter and show a filter-specific no-matching message with a reset action when none match; verify the flow test covers a matching filter, show-all reset and the no-matching message.
- [x] 2.3 Style the filter controls and active state consistently with the existing places styles; verify the page renders and `assets/app.js` still contains no `fetch`.
- [x] 2.4 Extend `tests/places_flow_test.php` to cover selection/details kept for a matching filter, cleared for an excluded one, filter reset on refresh and on a new city; verify the suite passes with the existing no-network wrapper still blocking provider requests.

## 3. Documentation

- [x] 3.1 Document the category filter in `README.md` and note it as an approved post-MVP extension in `AGENTS.md`; verify the texts describe filtering over the loaded list with no extra provider request.

## 4. Integration verification

- [x] 4.1 Run `php -l` for all changed PHP files and all eight fixture suites; verify no syntax errors and zero failures.
- [x] 4.2 Run `openspec validate add-category-filter --strict`; verify the change passes validation.

## Workflow follow-up

- Update `HANDOFF.md` if the session ends before this change is archived.
- Archive the change after implementation and review are complete.
