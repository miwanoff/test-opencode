# Design

## Context

See `proposal.md` for motivation. Current constraints that shape the approach:

- `settings.php` holds non-secret place-query defaults: `PLACES_RADIUS` (3000), `PLACES_CATEGORIES` and `PLACES_LIMIT`; `DATA_PROVIDER` is now `live` by default.
- `PlaceProvider::search(array $city)` has no request-scoped query input; `MockPlaceProvider` ignores query defaults and `GeoapifyPlacesClient` reads the radius from `settings.php` once per provider instance.
- `PlacesRequest` stores `status`, `rows`, `selected`, `filter`, `attribution`, `retry` and `city_id`; `perform()` resets selection and filter on every request, and `initial()` resets the whole places state on a new city.
- `index.php` constructs both providers once at boot and renders the places section from the stored state; request, refresh and retry are separate POST actions, and the category filter is a separate POST form.

## Goals / Non-Goals

**Goals:**

- Select the search radius from a fixed configured set without free-form input.
- Keep one provider request per explicit user action and keep radius changes out of the request path until submitted.
- Keep radius state tied to the current result set, with predictable refresh and new-city behavior.
- Keep the mock path network-free and the fixture suites deterministic.
- Keep the live circle query correct for any offered radius.

**Non-Goals:**

- Arbitrary or per-metre radius input.
- Distance-based filtering of already-loaded rows or mixing radii in one result set.
- Making mock fixtures vary by radius.
- Changing categories, the result limit, pagination or the provider-mode switch.

## Decisions

- **Radius is a parameter of the provider search, not a mutated settings array.** Extend `PlaceProvider::search(array $city, ?int $radiusMeters = null)`; the live adapter forwards the override to `GeoapifyPlacesClient::search()`, which uses it in the `circle` filter, while mock implementations accept and ignore it. Rebuilding a provider per request or copying `settings.php` into a per-request array was rejected because it duplicates wiring and couples the client to request handling.
- **The existing non-secret settings file owns the options and the default.** Add `PLACES_RADIUS_OPTIONS` (`[1000, 3000, 5000, 10000]`) next to `PLACES_RADIUS`. If the configured default is not in the option list, use the first option so the selector always has a valid value. Putting options in `settings.php` keeps technical ranges out of markup and tests.
- **A pure resolver validates input before any provider call.** A helper accepts the posted value, the allowed options and the fallback, and returns only an offered metre value. `PlacesRequest::perform()` receives an already resolved radius. This prevents crafted POST values from reaching the provider and keeps validation testable without rendering.
- **Radius lives in the places state.** `PlacesRequest::initial()` takes the default radius, `perform()` stores the radius used, and `error()` keeps the attempted radius so a retry reuses it. Older sessions without the key fall back to the configured default. This makes refresh predictable and lets the selector show the actual last request.
- **Changing the value never requests by itself.** The selector sits inside the existing request, refresh or retry form, so only the form's submit action sends a request. Auto-submitting on change was rejected because it would spend quota on accidental changes.
- **New city resets to the configured default.** Every `PlacesRequest::initial()` call site passes the resolved default, covering a first city choice, choosing another city and a full search reset. A refresh keeps the stored radius instead of resetting, because it repeats the same query scope.
- **A new request replaces the result set.** `perform()` already resets `selected` and `filter`; the radius is stored in the same state update, so old details and the old category filter cannot survive a radius change. This reuses the existing lifecycle instead of adding a second reset path.
- **Mock mode accepts but ignores the radius.** The control and state behave the same in both modes, while mock rows stay deterministic. Making fixtures radius-aware was rejected because it would add synthetic distance rules that do not exist in the live provider.
- **Selector labels are derived from metres.** `1000 → 1 км`, `3000 → 3 км`, and so on; no separate label map is needed for the agreed options. The control is a labelled `<select>` inside the existing forms; the active value is the stored radius or the default in the idle state.

## Risks / Trade-offs

- [Each applied radius change spends one Geoapify request] → requests remain explicit; the selector is never auto-submitted and no request is added on page load.
- [Mock results do not change with the radius] → document that mock is a fixed demo set; tests assert the query input, not different fixture rows.
- [Old sessions lack a radius key] → treat missing state as the configured default and keep all rendering safe.
- [Configured default is not offered] → fall back to the first configured option so the selector and provider always agree.
- [Provider contract change touches every implementation] → update both providers and their fixture assertions in the same change; the default optional parameter keeps existing calls source-compatible.
- [A crafted radius could reach the external API] → resolver accepts only configured options; an invalid value falls back without a provider call using it.

## Migration Plan

No migration required. The new state key defaults safely for existing sessions, and the tracked default radius remains 3 km. Rollback removes the selector and ignores the extra state key; the provider search keeps its optional parameter and defaults to `settings.php`.

## Open Questions

None that affect the specs, approach or task breakdown.
