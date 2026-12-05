# Design

## Context

See `proposal.md` for motivation. The current places step is server-rendered:

- `PlacesList::map()` turns the provider payload into rows with `place_id`, `name`, `category` (first category), `info` (first address line available), `lat` and `lon`.
- `PlacesRequest::select()` stores only the selected `place_id` in the session state; the row list stays unchanged.
- `index.php` renders each row as a POST form and marks the selected row with `is-selected`.
- `mock` and `live` providers already return the same shape; no new request or field is needed for the selected place.

## Goals / Non-Goals

**Goals:**

- Render a details block for the selected row on the same results page.
- Derive details from the already fetched row data only.
- Keep selection state and provider contracts unchanged in shape.
- Cover selection, replacement, refresh and city-change behavior in tests.

**Non-Goals:**

- A separate detail page, URL or route.
- A map, external links, photos, ratings or provider Details API calls.
- Persisting details beyond the current session result set.
- New dependencies, database changes or client-side data fetching.

## Decisions

- **Keep `selected` as a `place_id`.** The renderer resolves the row from the current `rows` list. Storing a full row copy in the session would duplicate state and risk showing stale data after a refresh or city change. The existing selection contract already guarantees the id belongs to the current list.
- **Extend the mapped row, not the provider payload.** Add optional `categories` and `address_lines` fields in `PlacesList::map()` while keeping the existing `category` and `info` fields for row display. This gives the details block all available values without re-reading the raw payload or changing the provider contract.
- **Use a pure lookup helper.** Resolve the selected row through a small helper (for example `PlacesList::findSelected()`), so the template stays simple and the behavior is unit-testable without rendering.
- **Render server-side.** The details block is part of the POST response, like the rest of the app. No JavaScript state or `fetch` is introduced; the existing loading script remains untouched.
- **Show only available values.** Name is always present for mapped rows; categories, address lines and coordinates are rendered only when present. Missing values are omitted rather than replaced with placeholders.
- **Escape every provider value.** The block uses the existing HTML-escaping helper for names, categories, addresses and coordinates.
- **Keep the details inside the places section.** The block appears after the list when a row is selected, with a Ukrainian heading. It disappears automatically when `selected` is reset by a refresh or by choosing another city.

Alternatives considered:

- A separate detail page was rejected as out of scope and explicitly excluded by the MVP boundary.
- A Geoapify Places Details request was rejected because it would add latency, quota cost and a second provider contract for data already available.
- Client-side details toggling was rejected because the current flow is server-rendered POST and a JS-only state would diverge from the existing selection model.

## Risks / Trade-offs

- [Provider data may make address and details look redundant] → Keep the row unchanged and show the full address only in the details block; omitted when empty.
- [Category lists can be long] → Render them as a wrapped text list with the existing styles; no truncation that would contradict “show available categories”.
- [Older session rows may lack the new optional keys] → Treat missing `categories` and `address_lines` as empty arrays in the renderer and helper.
- [Untrusted provider values] → Use the existing escaping helper for every displayed value.
- [Scope drift toward a map or detail page] → Record the on-page-details boundary in project documentation and keep map/external links out of the tasks.

## Migration Plan

No data migration is required. Existing sessions continue to work because the new row fields are optional. Reverting the change removes the details block and leaves the selection state compatible.

## Open Questions

None that affect the specs or task breakdown. Coordinate formatting and exact CSS spacing can be settled during implementation without changing behavior.
