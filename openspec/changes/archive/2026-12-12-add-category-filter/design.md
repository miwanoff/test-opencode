# Design

## Context

See `proposal.md` for motivation. The places step is server-rendered:

- `PlacesRequest::perform()` stores the full provider result as `rows` in the places session state; `select()` stores only a `place_id`.
- `PlacesList::map()` keeps `categories` per row and `findSelected()` resolves a selected row.
- `index.php` renders the list with POST forms and marks the selected row; `assets/app.js` only shows a loading state before submits.
- The configured requested categories live in `settings.php` as `PLACES_CATEGORIES`.

## Goals / Non-Goals

**Goals:**

- Filter the already-loaded rows by one configured category, with a show-all option.
- Keep the full row set so the filter can be changed or reset without another request.
- Keep selection and details consistent with the visible rows.
- Cover matching, empty results, selection clearing, refresh and city change with fixture tests.

**Non-Goals:**

- Free-text search, multiple simultaneous filters, distance or district filters.
- Changing the provider query, its categories or its limit.
- Client-side data fetching or a new dependency.
- Persisting the filter beyond the current result set.

## Decisions

- **Server-side POST filter, not client-side JavaScript.** The existing flow is server-rendered POST with a no-`fetch` policy. A POST action keeps one source of truth, works without JavaScript and stays testable through `index.php`. Client-side filtering was rejected because it would duplicate matching logic and diverge from session state.
- **Keep full `rows` and store a separate `filter` key.** Filtering replaces neither the provider rows nor the list session data. The renderer derives visible rows from `rows` + `filter`, so choosing "Усі" restores the full list with no request. Replacing `rows` with the filtered subset was rejected because reset would then require re-querying.
- **One new state key with a safe default.** `PlacesRequest::initial()`, `error()` and `perform()` set `filter` to an empty string; `perform()` also resets it, which covers refresh and city change. Older sessions without the key are treated as unfiltered.
- **Pure matching helper.** Add a small helper that decides whether a row matches a category: any row category equals the filter value or starts with `<filter>.`, which also includes provider subcategories such as `catering.cafe.coffee_shop`. Matching is case-insensitive.
- **Configured categories drive the options.** The filter offers the categories from `PLACES_CATEGORIES` with Ukrainian labels plus "Усі". A small label map covers known configured values and falls back to the raw category value for unknown ones. Dynamically deriving options only from returned rows was rejected because the agreed UI is one option per configured category, with an explicit no-matches message for empty results.
- **Filter transitions clear an excluded selection.** `PlacesRequest::filter()` sets the category, then clears `selected` when the selected row no longer matches. The details block is derived from the selected row, so it disappears with the selection. A filter action is ignored unless the state is `ready` and the category is an offered option.
- **Filtered-empty state is distinct from provider-empty.** When a filter is active and no rows match, the places section shows a filter-specific message and a reset action while keeping the list state `ready`; the provider-empty state keeps its existing meaning.
- **Controls are POST forms with accessible state.** Each option is a submit button with its category value, and the active option exposes `aria-pressed="true"`. "Усі" submits an empty category.

## Risks / Trade-offs

- [Provider returns categories outside the configured set] → the category is still stored on the row and shown in details, but the filter only offers configured categories; no request changes.
- [Old session rows may lack `categories`] → treat a missing list as no match and keep the row visible only under "Усі".
- [Selected place filtered out unexpectedly] → the transition clears the selection and details in the same state update, so stale details cannot render.
- [Filter controls add another POST path] → reuse the existing places action handling and the existing no-network test wrapper; no provider call is added.
- [Ukrainian labels drift from provider category names] → keep the mapping in one pure helper with a raw-value fallback, covered by a focused test.

## Migration Plan

No migration required. The new `filter` key defaults to unfiltered, so existing sessions continue to render the full list. Reverting the change removes the controls and the key is ignored.

## Open Questions

None that affect the specs or task breakdown.
