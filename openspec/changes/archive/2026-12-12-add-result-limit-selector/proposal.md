# Proposal

## Why

The number of returned places is now a fixed technical default (30). A short list is easier to scan, while a larger list represents more categories and makes the category filter more useful. Users cannot choose between the two without editing `settings.php`.

## What Changes

- Add a result-count selector to the places section: `12`, `30`, `50` with `30` as the default.
- Show the selector next to the radius selector in the request, refresh and retry forms. Changing the value alone issues no request; the explicit submit applies it.
- Send the selected count as the Places `limit` and store it with the current result set.
- A successful request with a new count replaces the list, clears the previous selection/details and resets the category filter.
- A refresh reuses the current count; choosing a new city resets the count to the configured default.
- Invalid or unoffered values are ignored and never reach the provider.
- Options and the default stay in non-secret `settings.php`.
- In `mock` mode the count is accepted and ignored, keeping fixtures deterministic.
- Not included: per-category requests, pagination or infinite scroll, changing the default, or any additional request per activation.

## Capabilities

### New Capabilities

- none

### Modified Capabilities

- `places-list`: adds a user-selectable result count and ties it to the provider query and result-set lifecycle.

## Impact

- `settings.php` — result-count options next to the existing default.
- `lib/PlaceProvider.php`, `lib/MockPlaceProvider.php`, `lib/GeoapifyPlacesProvider.php`, `lib/GeoapifyPlacesClient.php` — request-scoped count input.
- `lib/PlacesRequest.php` — count state, validation and request transitions.
- `lib/LimitOptions.php` — new pure helper for normalising labels and resolving a posted value (mirrors `RadiusOptions`).
- `index.php` — selector in the request, refresh and retry forms.
- `assets/style.css` — selector layout alongside the radius control.
- `tests/places_mock_test.php`, `tests/places_flow_test.php`, `tests/places_live_contract_test.php` — validation, rendering, lifecycle and query-parameter checks.
- `README.md`, `AGENTS.md` — document the selector and the selectable count.
- No new dependencies, database, secrets or extra requests; each applied count still costs one Places request.
- Builds on the `add-radius-selector` pattern and state; archive that change before applying this one.
