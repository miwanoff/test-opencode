# Proposal

## Why

City Guide currently stops at a chosen city: the archived `add-city-search` change deliberately ends before any places lookup. `PRD.md` §5 and §7 define the next MVP step — a simple list of interesting places for that city — so this change adds that step as a small, self-contained capability. It stays Mock-first and keeps a one-switch path to the live Geoapify Places API, without turning unverified API behavior into product requirements.

## What Changes

- After a city is chosen (single match or explicit disambiguation), the user can request places for **that** city. The chosen city is reused from the existing handoff; no second geocoding request is issued.
- A new provider contract returns a Geoapify Places-shaped `results` array. `MockPlaceProvider` supplies deterministic fixtures by default; `GeoapifyPlacesProvider` is a thin live adapter. Both use the existing non-secret `DATA_PROVIDER` setting (`mock`/`live`) — no second mode switch and no new credential.
- Results render as simple rows: name, category when provided, and short information when provided. Missing optional fields are omitted rather than invented. Row selection marks/keeps the chosen place in the list; there is no navigation and no detail page.
- States: loading, places not found, request error with retry, and a selected row. Live provider failures are shown as errors and are **never** replaced by fixtures.
- Attribution follows the established rule: live results show `Powered by Geoapify` plus available `datasource.attribution`; mock results show «Демо-дані» and no Geoapify link.
- The live adapter consumes the already documented Geoapify key. Only a non-secret Places endpoint entry is added to the configuration contract and `.env.example`; no secret value is written to tracked files.
- Defaults recorded for implementation, not fixed product decisions: a small initial Geoapify category set and a bounded search area around the chosen city coordinates. PRD §10 questions (coverage, exact city bounds, Ukrainian names) remain open and are checked by live verification tasks before `live` is enabled.
- Out of scope: category filters, map, photos, ratings, booking, detail page, translations, database, authentication, admin panel, caching and search history.
- No breaking change and no requirement change to `city-search`: it still ends at the selected city and must not start a places search itself.

## Capabilities

### New Capabilities

- `places-list`: Requesting interesting places for the already chosen city through one swappable provider contract, rendering name/category/short info rows with loading, empty, error/retry and row-selection states, plus mode-aware attribution.

### Modified Capabilities

- None. `city-search` keeps its 14 requirements unchanged; places are requested only after an explicit user action in the new capability.

## Impact

- **Code:** new provider interface, mock fixtures, live Places adapter and a pure row mapper; the existing `index.php` screen, styles and small JavaScript gain a places section. Stack stays PHP without a framework, HTML, CSS and JavaScript; no new dependency.
- **Configuration:** `ConfigLoader`/`config.php` gain an optional, non-secret `GEOAPIFY_PLACES_URL` with the official default; `.env.example` documents the variable name only. `settings.php` remains the single mode switch and stays `mock`.
- **External service:** Geoapify Places API on the same plan as Geocoding. Attribution and current Free-plan limits must be re-checked before live verification; one request per places search, no cache. Response fields, category codes, coverage and language are treated as unverified until checked against real responses.
- **Verification:** fixture-based tests for every state and no-network mock boot, then a live verification task against the Ukraine + Europe test set before anyone switches `DATA_PROVIDER=live`. `PRD.md` is not changed.
