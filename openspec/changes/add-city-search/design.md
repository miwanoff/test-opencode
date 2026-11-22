# Design

## Context

See `proposal.md` for motivation. The repository is currently documentation-only and targets PHP without a framework, HTML, CSS and JavaScript. There is no database, authentication, or existing spec to extend. Geoapify Geocoding API is the provisionally selected provider; availability was checked manually and Free-plan terms were verified from official documentation, but response details are not yet verified. Behavior requirements live in `specs/city-search/spec.md`.

## Goals / Non-Goals

**Goals:**

- Keep the API credential out of browser code and out of Git.
- Render the attribution required by the Geoapify Free plan near the results.
- Turn a Geoapify response into a small, explicit set of observable states: one match, several matches, no matches, request error, loading.
- Make the agreed city/town filter deterministic by scoping the request and filtering by the documented result type.
- Put verification of unverified Geoapify response behavior into the first implementation slice rather than into a separate spike.

**Non-Goals:**

- Places search, categories, map, photos, ratings, booking, detail page.
- Database, authentication, admin panel, caching or search history.
- A locally maintained synonym dictionary for city names.
- Freezing the exact selected-city payload contract for the next step.

## Decisions

### Provider: Geoapify Geocoding API (Free plan)

Geoapify is used for city lookup in the first implementation. Alternatives considered were OpenTripMap and GeoNames from `PRD.md §9`; they are not used here because Geoapify was chosen during Explore. Official pricing/docs state: Free plan gives 3,000 credits/day and up to 5 requests/second; one Geocoding request costs one credit; commercial use is allowed on the Free plan provided the required attribution is shown. Attribution is therefore a requirement, not a deferred check.

### Server-side request and key protection

The browser submits the city name to the PHP entrypoint; PHP calls Geoapify and renders the result. This keeps the key server-side and gives one place to apply type filtering, error mapping and attribution rendering.

- Alternative: direct JavaScript `fetch` to Geoapify — rejected because it exposes the key and makes consistent error handling harder.
- The credential is read from configuration outside code/Git; only `.env.example` may document the variable name.
- Where the hosting setup allows, restrict the key by IP or HTTP referrer as defense in depth.

### City-scoped query and place-type filtering

The request uses Geoapify's `type=city` parameter and `limit=8`. Filtering then uses `result_type`: `city` is the default valid value; any additional populated-place value is included only if verification task 1.2 confirms it. Other values (`district`, `county`, `state`, `suburb`, `postcode`, etc.) and unknown values are hidden.

- `town` is not in Geoapify's documented `result_type` enum, so it is not hardcoded as valid until verified.
- Alternative: heuristic filtering by name/address text — rejected as unreliable for administrative areas.
- Alternative: show all results — rejected because it contradicts the agreed requirement.

### No local synonym dictionary

Alternative scripts and spellings are resolved by Geoapify. The application performs `trim` and case handling only. This follows the Explore decision that Geoapify, not local code, matches `Київ` / `Kyiv` / `Kiev`.

- Alternative: a maintained synonym map — rejected during Explore; it would add upkeep.

### Attribution rendering

Render a `Powered by Geoapify` follow-link near the results and include `datasource.attribution` from the response when present. This satisfies the Free-plan license obligation and PRD §10.

### Server-rendered flow with minimal JavaScript

Use an HTML form POST to PHP with server-rendered states; JavaScript is limited to showing the loading indication and preserving the entered value.

- Alternative: a client-side SPA — rejected as unnecessary for one MVP step and at odds with the no-framework constraint.

### Selected city passed without another lookup

The chosen Geoapify result is retained for the subsequent step. Its exact field set is not fixed here; the next function's contract is defined separately per `AGENTS.md`.

### Decisions resolved during Review — applied as defaults

These were assumptions during Explore. They are now standard technical/default decisions under `AGENTS.md`; none changes an agreed product requirement.

| Id | Resolved default | Rationale |
|---|---|---|
| R1 | Reject only empty input after `trim`; no 2-character minimum | Standard validation, no product impact |
| R2 | `limit=8`; show all valid matches returned within that limit | Bounded list without an extra UX rule |
| R3 | No caching or search history; retry is a new request | No database; quota is expected to cover MVP verification and is monitored |
| R4 | Payload contract deferred | `AGENTS.md` assigns API contracts to a separate step |
| R5 | Ukraine + Europe is a test set, not a filter | PRD §10 defines it for first testing |
| L1 | Free plan with attribution | Official terms allow commercial use with attribution |

## Risks / Trade-offs

- [Unverified `result_type` values] -> Task 1.2 runs before the filter in task 3.2; expected result is a recorded value set for the test cities. If values differ from `city`, update the filter and spec before task 3.2 — do not guess.
- [Alternative-spelling coverage] -> Task 1.3 runs before task 4.2; expected result is the same `place_id` for equivalent spellings or a recorded failure. If Geoapify fails, escalate to Review instead of adding a local dictionary.
- [Ambiguous-match shape and ranking] -> Task 1.2 records how duplicates are represented; the list uses the confirmed `limit=8`.
- [Attribution missing] -> Requirement, decision and task 4.4 added; expected result is visible Geoapify and data-source attribution near results.
- [API key leakage] -> Server-side call only; no secrets in code or Git; `.env.example` documents the variable name; restrict key by IP/referrer where possible.
- [Free-plan quota] -> One request per search, no cache by default; monitor 3,000 credits/day and 5 req/s. Revisit rate-limit handling only if usage approaches limits.

## Migration Plan

Greenfield slice: no existing code to migrate and no data to move. Rollback consists of reverting the files added by this change. No database or session migration is involved.
