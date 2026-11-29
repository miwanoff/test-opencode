# Design

## Context

See `proposal.md` for motivation and `specs/places-list/spec.md` for behavior. The repository already has a POST-driven single screen: `settings.php` holds the non-secret `DATA_PROVIDER` switch, `config.php` is loaded only in `live` mode, `index.php` stores the city search in `$_SESSION['city_search']` with `chosen`/`chosen_raw`, and `CitySearch` is a pure mapper. There is no database, no framework and no dependency manager. Places are not fetched anywhere yet. `PRD.md` §10 still leaves coverage, exact city bounds and name language unresolved, so live behavior is verified rather than assumed.

## Goals / Non-Goals

**Goals:**

- Add one extra user action from the chosen city to a bounded list of places, reusing the existing handoff.
- Keep the mock path fully local and make live enablement a mode switch plus the existing key, not a second integration.
- Preserve the existing provider/mapper/session conventions so the change stays small and testable.
- Keep credentials server-side and keep live failures honest.

**Non-Goals:**

- Rewriting city search, its client, its mapper or its states.
- Category filters, map, photos, ratings, booking, detail page, translations, caching or history.
- Introducing a dependency, a database, authentication or an admin panel.

## Decisions

### Reuse the single mode switch

`DATA_PROVIDER` in `settings.php` stays the only mode setting. `index.php` constructs a place provider next to the existing city provider from the same value; both are `mock` or both are `live` in any given boot.

- Alternative: a separate `PLACES_PROVIDER` setting — rejected because two switches can disagree and would create a mixed UI with unclear attribution.
- Mock boot still includes neither `config.php` nor `.env`, matching `city-search`.

### Parallel provider contract and shared mapper

A places provider accepts the chosen city row and returns a Geoapify Places-shaped payload: `['results' => [...]]`. `MockPlaceProvider` holds deterministic fixtures; `GeoapifyPlacesProvider` delegates to a small Places client. A pure mapping helper converts either plain rows or GeoJSON `properties` into display rows, mirroring `CitySearch::filterValid()`.

- Alternative: a new normalized DTO for places — rejected because it duplicates mapping and can silently drift from real responses. Mapping stays in one helper and consumes only the shared payload shape.
- Providers signal failure with an exception; neither returns a substituted list.

### Chosen city as the only query input

The stored `chosen_raw` result supplies latitude, longitude and place identifier. If coordinates are missing or invalid, the places action leads to the request-error state instead of guessing a location. No geocoding call is repeated.

- Alternative: pass only the city name to the Places API — rejected because it would reintroduce an ambiguous lookup and a second request.
- The full result, not just the display name, is already retained by `city-search`; this change consumes it without changing that contract.

### Query defaults kept out of secrets

The live request uses a bounded area around the city coordinates (`circle`), a small initial category set and a bounded result limit. Radius, categories and limit live in the tracked, non-secret `settings.php` alongside `DATA_PROVIDER`, so mock mode needs no `.env` file.

- Alternative: read these defaults from `.env` — rejected because mock mode would then depend on the secret configuration file.
- These values are implementation defaults, not product decisions. A live verification task records what the API actually returns and may adjust them without changing `places-list` requirements.
- One activation issues one request; no cache or retry buffer is introduced.

### Configuration extension without a new secret

`ConfigLoader` gains an optional non-secret `GEOAPIFY_PLACES_URL` with the official Places endpoint as default; `.env.example` documents the variable name only. The existing Geoapify key is reused for both APIs.

- Alternative: require the URL in `.env` — rejected because it would break existing live setups for no behavioral gain.
- Alternative: hardcode the URL in the live adapter — rejected because tests need a seam and the project already centralizes endpoint validation in `ConfigLoader`.
- Configuration failures keep the existing neutral 503 page and value-free diagnostics.

### Session state and rendering

The `city_search` session bucket gains a `places` subarray with status, rows, selected identifier and attribution. Any new city search or selection resets it, so old places cannot be shown for a different city. Rendering stays server-driven: POST forms for request/retry/select, and the existing small JavaScript is generalized to reveal a loading indicator for those forms.

- Alternative: a separate session key — rejected because it needs extra synchronization and risks stale results after city changes.
- Alternative: client-side `fetch()` — rejected because the key stays server-side, the current UX is already POST-based, and it would add JavaScript without changing observable behavior.

### Attribution and demo labeling

Places results follow the same rule as city results: mock shows «Демо-дані» and no Geoapify link; live shows `Powered by Geoapify` plus `datasource.attribution` when available. The attribution area is separate from the city one so each result set is labeled correctly.

## Risks / Trade-offs

- [Real Places payload differs from the documented shape] → contract tests assert identical field sets from both providers; live verification runs before `live` is enabled.
- [Category codes or coverage are wrong] → defaults are narrow and centralized; verification records observed categories and results for the Ukraine + Europe test set, with escalation if the agreed scenario cannot be met.
- [Circle radius includes places outside administrative city bounds] → PRD §10 is unresolved; the radius is a documented technical default and verification notes the effect. A product decision, if needed, is escalated rather than silently baked into the spec.
- [Place names and short info may not be Ukrainian] → no translation or placeholder text is promised; optional fields are omitted when absent.
- [Free-plan quota or rate limit] → one Places request per activation, no cache; current terms and attribution are re-checked during verification.
- [Chosen city has no coordinates] → explicit request-error state instead of a guessed location.
- [Stale places after city change] → reset the `places` subarray on every city search/selection and cover it with a test.

## Migration Plan

No data or session migration. The default stays `mock`, so existing local use is unchanged. To enable live, complete the verification tasks, keep `DATA_PROVIDER=live`, and use the existing key; `GEOAPIFY_PLACES_URL` is optional. Rollback is setting `DATA_PROVIDER` back to `mock`; no files, database or session state need reverting.

## Open Questions

These do not block the mock implementation or the task breakdown; they are checked before live enablement and would only change the default values, not the requirements:

- Which Geoapify category codes give a useful mix for the first test cities, and whether they match the PRD expectation of cafés and similar places.
- Whether a radius around the city centre is acceptable for the first test set, or whether administrative boundaries are required by the product owner.
