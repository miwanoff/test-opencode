# Proposal

## Why

The places list currently shows every returned place in one mixed list. With a bounded but varied result set (sights, cafes, restaurants, parks, museums), the user cannot quickly narrow it to the kind of place they want. Filtering the already-loaded rows adds this without another provider request, a new dependency or leaving the page.

## What Changes

- Add a category filter to the places results: "Усі" plus one option per configured place category.
- Filter options use the configured category set from `settings.php` and Ukrainian labels.
- Selecting a filter narrows the visible rows to places whose categories match the chosen category or one of its subcategories; no provider request is made.
- Filtering is a server-side POST action, consistent with the existing places flow; no client-side fetching is introduced.
- The active filter is stored with the places state, marked visibly, and can be reset with "Усі".
- If the selected place no longer matches the active filter, its selection and details are cleared.
- A filter that matches no rows shows a clear message plus a way to reset, instead of an empty list.
- Requesting places again or choosing another city clears the filter along with the list and selection.
- Not included: free-text search, multi-select filters, distance or district filters, changing the provider request, new API calls, a map, or a separate detail page.

## Capabilities

### New Capabilities

- none

### Modified Capabilities

- `places-list`: adds filtering of the current result set by category and defines how filter state interacts with rows, selection, details, refresh and city changes.

## Impact

- `lib/PlacesList.php` — pure category matching/filtering helper.
- `lib/PlacesRequest.php` — filter state transition that narrows rows and clears an excluded selection.
- `index.php` — filter controls and filtered-empty message in the places section.
- `assets/style.css` — filter control styles.
- `tests/places_mock_test.php` and `tests/places_flow_test.php` — matching and end-to-end filter scenarios.
- `README.md` and `AGENTS.md` — document the filter as the next scope extension.
- No new dependencies, no database, no secrets and no additional provider requests.
