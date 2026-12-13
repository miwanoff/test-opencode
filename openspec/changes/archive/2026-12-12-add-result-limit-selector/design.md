# Design

## Context

See `proposal.md` for motivation. Current constraints that shape the approach:

- The radius selector from `add-radius-selector` already establishes the pattern: a non-secret option list in `settings.php`, a pure resolver, a `radius` key in the places state, and a selector inside the request, refresh and retry forms.
- `settings.php` now holds `PLACES_RADIUS`, `PLACES_RADIUS_OPTIONS`, `PLACES_CATEGORIES` and `PLACES_LIMIT` (30).
- `PlaceProvider::search(array $city, ?int $radiusMeters = null)` already carries one request-scoped input; `GeoapifyPlacesClient` stores categories/radius/limit from settings and validates them once.
- `PlacesRequest` stores `status`, `rows`, `selected`, `filter`, `attribution`, `retry`, `city_id` and `radius`; `perform()` resets selection and filter on every request, `initial()` resets the whole state on a new city.
- The category filter works only over the rows already loaded, so the count controls how many categories can be present.

## Goals / Non-Goals

**Goals:**

- Select the result count from a fixed configured set without free-form input.
- Keep one provider request per explicit user action and keep count changes out of the request path until submitted.
- Keep the count tied to the current result set with predictable refresh and new-city behavior.
- Keep the mock path network-free and the fixture suites deterministic.
- Keep the live Places query correct for any offered count.

**Non-Goals:**

- Per-category requests, pagination, infinite scroll or result batching.
- Making mock fixtures vary by count.
- Changing radius, categories, the provider-mode switch or the default count.
- Guaranteeing that every category appears in a mixed-category response.

## Decisions

- **A pure `LimitOptions` helper mirrors `RadiusOptions`.** It normalises the configured list, builds labels and resolves a posted value against the options with a fallback. A shared abstraction for both selectors was rejected for now: the label rules differ, and a third numeric selector is not yet needed; duplicating a small pure helper keeps the existing radius code and tests untouched.
- **The existing settings file owns the options and the default.** Add `PLACES_LIMIT_OPTIONS` (`[12, 30, 50]`) next to `PLACES_LIMIT` (30). If the configured default is not offered, the helper falls back to the first option so the selector and the provider always agree.
- **The count is a second optional parameter of the provider search.** Extend the contract to `search(array $city, ?int $radiusMeters = null, ?int $limit = null)`. The live client uses the override in the query limit, while mock implementations accept and ignore it. A value-object refactor of the provider input was rejected because it would also rewrite the already-implemented radius path; if a third request-scoped input appears later, that refactor becomes worthwhile.
- **Validation happens before any provider call.** `LimitOptions::resolve()` accepts only a numeric value present in the configured options. `PlacesRequest::perform()` receives an already resolved count, so a crafted POST value never reaches the external API.
- **The count lives in the places state.** Add a `limit` key to `initial()`, `error()` and `perform()`. An error keeps the attempted count so a retry repeats it; older sessions without the key fall back to the configured default.
- **Changing the value never requests by itself.** Both selectors sit inside the existing request, refresh or retry form, so only the form's submit action sends a request. Auto-submitting on change was rejected because it would spend quota on accidental changes.
- **Request and refresh fallbacks differ.** A first or repeated request falls back to the configured default, while refresh/retry falls back to the stored count (then the default for old state). This mirrors the radius behavior and keeps refresh predictable.
- **A new request replaces the result set.** `perform()` already clears `selected` and `filter`; the count is stored in the same state update, so old details and the old category filter cannot survive a count change.
- **Mock accepts but ignores the count.** The control and state behave the same in both modes while mock rows stay deterministic. Making fixtures count-aware was rejected because it would add a fake quantity rule that the live provider does not share.
- **Labels are derived from the number.** `12 → 12 місць`, `30 → 30 місць`, `50 → 50 місць`. The control is a labelled `<select>` inside the existing forms; the active value is the stored count or the default in the idle state.
- **No cost change per request.** Geoapify documents 1 Places request as 1 credit, independent of the result limit; the selector only changes response size and page length. This is not used to make requests cheaper, only to explain that the control adds no extra requests.

## Risks / Trade-offs

- [A larger count makes a longer page] → the user chooses; the default 30 is a middle ground, and smaller options remain available.
- [Mock results do not change with the count] → document that mock is a fixed demo set; tests assert the query input, not different fixture rows.
- [Old sessions lack a `limit` key] → treat missing state as the configured default and keep all rendering safe.
- [Configured default is not offered] → fall back to the first configured option.
- [Provider signature grows a third parameter] → keep optional defaults source-compatible; plan a query value object if more inputs appear.
- [A larger count still cannot guarantee a category] → the category filter remains loaded-rows-only; the count improves representation but is not a per-category guarantee.
- [This change builds on an unarchived radius change] → archive `add-radius-selector` before applying and archiving this change.

## Migration Plan

No migration required. The new state key defaults safely for existing sessions, and the tracked default count stays 30. Rollback removes the selector and ignores the extra state key; the provider search keeps its optional parameter and defaults to `settings.php`.

## Open Questions

None that affect the specs, approach or task breakdown.
