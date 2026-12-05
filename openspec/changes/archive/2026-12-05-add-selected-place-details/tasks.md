# Tasks

## 1. Row data for details

- [x] 1.1 Extend `PlacesList::map()` to keep optional `categories` and `address_lines` values while preserving the existing `category` and `info` fields; verify with a focused mapping assertion that complete and sparse rows map correctly.
- [x] 1.2 Add a pure helper that returns the selected row from the current row list by `place_id`; verify with checks for a matching id, a missing id and a stale id.

## 2. Details block on the results page

- [x] 2.1 Render a Ukrainian-labelled details block after the places list only when the selected id matches a current row; show the name and available categories, address lines and coordinates; verify `tests/places_flow_test.php` covers complete and sparse details.
- [x] 2.2 Add styles for the details block consistent with the existing places styles; verify the page renders and no new dependency or client-side data request is introduced.
- [x] 2.3 Extend `tests/places_flow_test.php` to verify replacement updates the details, refresh clears them and a new city clears them; verify the suite passes with the existing no-network wrapper still blocking provider requests.

## 3. Documentation of decisions and scope

- [x] 3.1 Record Geoapify as the chosen provider, Ukrainian as the interface language, global city search with a 3 km radius and on-page place details in `AGENTS.md` and `README.md`; verify the texts match the implemented behavior and still say a map and a separate detail page are out of scope.
- [x] 3.2 Update the places documentation so the selection step describes the on-page details block; verify the README no longer describes selection as highlight-only.

## 4. Integration verification

- [x] 4.1 Run `php -l` for all changed PHP files and all eight fixture suites; verify no syntax errors and zero failures.
- [x] 4.2 Run `openspec validate add-selected-place-details --strict`; verify the change passes validation.

## Workflow follow-up

- Update `HANDOFF.md` if the session ends before this change is archived.
- Archive the change after implementation and review are complete.
