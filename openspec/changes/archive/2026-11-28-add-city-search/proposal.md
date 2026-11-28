# Proposal

## Why

City Guide needs its first user-visible step: turning a typed city name into one concrete, validated city that later steps can use. `PRD.md` defines this scenario but explicitly treats the need and API result quality as unverified hypotheses; this change implements only that entry step with Geoapify Geocoding API as the **provisionally selected** provider, without pulling in places search or later features.

## What Changes

- **Agreed in Explore / already in PRD:**
  - Add a city-name input and a submit button on the main screen.
  - Search cities through the external **Geoapify Geocoding API** (provisionally selected for the first implementation; availability checked manually).
  - Accept input in **Ukrainian and Latin** script. The app applies `trim` and case handling; matching `Київ` / `Kyiv` / `Kiev` is delegated to Geoapify and must be verified during implementation.
  - Send Geoapify's `type=city` parameter and treat only results whose `result_type` is confirmed as a populated city or town by verification task 1.2 as valid candidates. By default use `result_type=city`; other, non-place and unknown values (district, county, state, suburb, postcode, etc.) are hidden.
  - When several valid matches exist, show a choice with country or region when the API provides it.
  - Provide loading, city-not-found, request-error and retry states with clear messages (from PRD §5, §7).
  - Display the required Geoapify attribution (`Powered by Geoapify` follow-link) and the data-source attribution from `datasource.attribution` near the results. This is a license obligation of the Free plan, not an optional feature.
  - Use **Ukraine + Europe** as the first test geography.
  - Hand the selected Geoapify result to the next step (places) without a second lookup; the exact payload contract is defined separately per `AGENTS.md`.
  - Keep out of scope: places search, categories, map, photos, ratings, booking, detail page, database, authentication, admin panel.

- **Decisions resolved during Review — defaults, not new product requirements:**
  - `[R1]` Reject only an empty name after `trim`; no arbitrary 2-character minimum. Standard validation, no impact on the agreed scenario.
  - `[R2]` Request `limit=8` and show all valid matches returned within that limit. Keeps the list bounded without adding a separate UX rule.
  - `[R3]` No caching or search history; retry issues a new request. There is no database; the Free-plan quota is expected to cover MVP verification and is monitored in task 3.4.
  - `[R4]` Do not freeze the selected-city payload fields in this change. `AGENTS.md` assigns API contracts to a separate step.
  - `[R5]` Ukraine + Europe is a test set, not a hard filter. PRD §10 defines it for first testing.
  - `[L1]` Use the Geoapify Free plan with attribution. Official terms permit commercial use with attribution; limits are 3,000 credits/day and 5 requests/second, with 1 Geocoding request = 1 credit.

- **Unverified Geoapify behavior — verified during implementation, not assumed here:**
  - Which `result_type` values actually occur for the test cities and whether `town` ever appears.
  - How alternative names and scripts are represented.
  - How ambiguous matches are ranked and represented.

## Capabilities

### New Capabilities

- `city-search`: Accepting a Ukrainian or Latin city name, querying Geoapify Geocoding API with `type=city`, filtering to confirmed city/town results, disambiguating when needed, rendering required attribution, and yielding a selected city with its loading/not-found/error states.

### Modified Capabilities

- None. The project currently has no specs (`openspec list --specs` returns no specs), so no existing capability requirements change.

## Impact

- **Scope:** first slice of the MVP only; ends at the selected city, before any places lookup.
- **Implementation stack:** PHP without a framework, HTML, CSS and JavaScript. No new dependency without separate agreement.
- **External service:** Geoapify Geocoding API on the Free plan. API credentials must stay outside code and Git; only `.env.example` may document the variable name, and the key should be restricted by IP/referrer where the hosting setup allows.
- **License:** official Geoapify pricing/docs confirm Free-plan commercial use with required attribution (`Powered by Geoapify` plus data-source attribution). Attribution is implemented as a requirement, not deferred.
- **No changes to** `PRD.md`, database, authentication, map or future-feature specs.
- **Decisions for Review:** none remain. R1–R5 and L1 were resolved as defaults above; technical verification is covered by tasks 1.2–1.3.
