# Design

## Context

See `proposal.md` for motivation. The repository now contains a working city-search slice: `index.php`, `config.php` with `ConfigLoader`, `GeoapifyClient`, `CitySearch`, minimal assets and tests. The entrypoint currently loads `config.php` unconditionally, so a malformed or missing `.env` blocks the whole UI and shows a neutral 503 page. The existing mapper already turns a Geoapify-shaped `results[]` payload into the candidates and attribution used by every UI state. No main capability spec exists yet; this change remains a delta for `city-search`. Stack stays PHP without a framework and without new dependencies.

## Goals / Non-Goals

**Goals:**

- Make the application fully usable locally with no API key, no secret config and no network access.
- Keep every already implemented observable behavior: search, loading, one match, disambiguation, not-found, error/retry, attribution and selected-city handoff.
- Introduce two interchangeable providers behind one contract, with mock as the default.
- Keep the live path honest: real Geoapify responses, real errors, no fixture fallback.
- Reduce live verification to a single mode switch once key/response checks are done.

**Non-Goals:**

- Places search, categories, map, photos, ratings, booking, detail page.
- Database, authentication, admin panel, caching or search history.
- A production synonym dictionary for city names.
- Freezing the exact selected-city payload contract for the next step.
- Rewriting the existing request client, mapper, CSS or JavaScript beyond a demo badge.

## Decisions

### Provider mode stored outside secrets

A tracked, non-secret `settings.php` returns `DATA_PROVIDER` with default value `mock`. The entrypoint reads it first and loads `config.php` (and therefore `.env`) **only** when the value is `live`.

- Alternative: read `DATA_PROVIDER` from the same `.env` — rejected because mock mode would then depend on the secret file it is meant to avoid.
- Alternative: a web-server environment variable — rejected as less simple for local PHP and easy to misconfigure; it can be added later as an override without changing the contract.
- Switching to live is one literal change in `settings.php`; no interface, mapper or state logic changes.

### Common provider contract

`CityProvider::search(string $name): array` returns the existing Geoapify-shaped internal payload: `['results' => [...]]` with `result_type`, `place_id`, `name`, country/region, coordinates and `datasource.attribution` when available.

- `GeoapifyProvider` is a thin wrapper over the existing `GeoapifyClient::search()`; the client, its request parameters and its error messages stay unchanged.
- `MockProvider` returns fixtures in the same documented shape, so `CitySearch::filterValid()` and `CitySearch::dataSourceAttribution()` remain the single mapping path.
- Alternative: a new normalized DTO with different fields — rejected because it would rewrite the mapper, session handoff and tests without changing observable behavior.
- Both providers signal failure with an exception; neither returns partial or substituted data.

### Deterministic mock fixtures

Mock data is derived from the documented Geoapify response format and covers one result, several same-named cities, an empty result set and a provider error. Reserved demo queries select the fixture; ordinary names do not accidentally trigger error behavior.

- Equivalent spellings in fixtures share a `place_id` so the existing matching scenario is testable without a live key.
- Fixtures are test doubles only; they are not a production synonym map.
- Mock mode performs no I/O beyond rendering; no API transport is constructed.

### Mode-aware labeling and attribution

The user-approved interpretation: mock shows «Демо-дані» and does **not** show the `Powered by Geoapify` link, because the records are synthetic. Live keeps the required link plus `datasource.attribution` exactly as implemented.

- Alternative: show the Geoapify link in both modes — rejected as false attribution for demo records.
- The rest of the UI, including retry and error wording, is shared.

### Security and error handling retained

The API key stays server-side and outside Git; `config.php` remains the only secret reader. The neutral 503 page and value-free `ConfigException` diagnostics still apply when live mode has bad configuration. No stack trace, path, config value or payload reaches the browser. A live provider failure maps to the existing request-error state, never to mock data.

### Review defaults remain in force

R1 (trim-only validation), R2 (`limit=8`), R3 (no cache/history), R4 (payload contract deferred), R5 (Ukraine + Europe as test set) and L1 (Free plan with attribution) are unchanged. R2 applies to live requests and to the shape of mock fixtures.

## Risks / Trade-offs

- [Mock payload drifts from real Geoapify responses] → shared contract tests assert identical fields; live verification tasks 1.2/1.3 still run before enabling `live`.
- [Demo data mistaken for real results] → «Демо-дані» badge and no Geoapify link in mock mode.
- [Live configuration still broken] → local development and review no longer depend on it; live mode keeps neutral 503 plus server-side value-free diagnostics.
- [Silent fallback hides provider outages] → explicitly forbidden in spec and covered by a forced-failure contract test.
- [Reserved demo queries confuse real users] → they are documented as demo-only and never used as synonyms in production logic.
- [Free-plan quota] → one request per search in live mode, no cache; mock mode consumes no credits.

## Migration Plan

No data or session migration: mock is the default from the first boot. To move to live, set `DATA_PROVIDER=live` in `settings.php`, provide a valid `.env` with the Geoapify key, and complete tasks 1.2, 1.3, 2.2 and 5.3 first. Rollback is setting the value back to `mock`; no files, database or session state need to be reverted.
