# Proposal

## Why

The places query currently uses one fixed 3 km radius from the chosen city centre. Users cannot widen a too-sparse list or narrow an overly broad one without editing `settings.php`, which is a server-side technical default rather than a user control.

## What Changes

- Add a search-radius selector to the places section: `1 км`, `3 км`, `5 км`, `10 км`.
- The selector is shown once a city is chosen and is submitted only with the existing explicit request/refresh action; changing the value alone issues no request.
- The chosen radius is stored with the current places result and used for the live Geoapify `circle` filter.
- A successful request with a new radius replaces the list, clears the previous selection/details and the category filter.
- A refresh reuses the current radius; choosing a new city resets the radius to the configured default (3 km).
- Invalid or unoffered radius values are ignored and never reach the provider.
- Radius options and the default stay in non-secret `settings.php`.
- Not included: free-form radius input, distance filtering of already-loaded rows, changing the category set or result limit, a map, or a separate page.

## Capabilities

### New Capabilities

- none

### Modified Capabilities

- `places-list`: adds user-selectable search radius and ties it to the provider query and result-set lifecycle.

## Impact

- `settings.php` — radius options list next to the existing default.
- `lib/PlaceProvider.php`, `lib/MockPlaceProvider.php`, `lib/GeoapifyPlacesProvider.php`, `lib/GeoapifyPlacesClient.php` — request-scoped radius input.
- `lib/PlacesRequest.php` — radius state, validation and request transitions.
- `index.php` — selector in the request, refresh and retry forms.
- `assets/style.css` — selector layout.
- `tests/places_mock_test.php`, `tests/places_flow_test.php`, `tests/places_live_contract_test.php` — validation, rendering, lifecycle and query-parameter checks.
- `README.md`, `AGENTS.md` — document the selector and replace the fixed-3-km wording.
- No new dependencies, database, secrets or additional requests beyond the explicit user action.
