# Proposal

## Why

Selecting a place currently only highlights its row. The provider response already contains useful details (categories, address, coordinates), but the user cannot inspect them without leaving the list. An on-page details block makes the selected result clearer within the existing flow and avoids a separate page, a map, or new dependencies.

## What Changes

- When a place row is selected, show a details block on the same results page.
- Details use only data already fetched and mapped; no additional provider request is made.
- Show available fields: name, category/categories, address and coordinates. Omit absent fields instead of filling placeholders.
- Update the details when the selection changes; clear them when the selection or the places list is reset.
- Mock mode uses the same block with demo data; live mode keeps the existing Geoapify and data-source attribution.
- Keep interface labels Ukrainian, consistent with the current UI.
- Not included: a separate detail page, a map, external links, photos, ratings, or new provider fields that would require extra requests.
- **Scope note:** this changes the existing selection behavior but stays within the MVP boundary: details appear on the same page, while a map and a separate detail page remain out of scope.

## Capabilities

### New Capabilities

- none

### Modified Capabilities

- `places-list`: the place row selection requirement changes from highlight-only to highlight plus an on-page details block; a new requirement defines which details are shown and when they are cleared.

## Impact

- `index.php` places rendering.
- `lib/PlacesList.php` mapping or a small helper for detail fields.
- `lib/PlacesRequest.php` only if a lookup helper is needed; the selected place id is already stored.
- `assets/` styles for the details block.
- `tests/places_flow_test.php` and possibly a small pure mapping test.
- No new dependencies, no database, no extra API requests and no secrets.
