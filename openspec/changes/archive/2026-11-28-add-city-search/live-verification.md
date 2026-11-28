# Live verification note

Date: 2026-11-28

Owner confirmed personally that live city search works. The integration output quoted below was produced by the owner with `tests/geoapify_integration.php`; the script prints no API key, full request URL or configuration values.

## 1.2 Real response shape

Queries: Київ, Львів, Одеса, Варшава, Мюнхен. Result: `CITY_QUERIES: 5`, `CITY_QUERY_FAILURES: 0`.

- Observed `result_type`: `city` only (`OBSERVED_RESULT_TYPES: city`). `town` did not appear (`TOWN_SEEN_ANYWHERE: no`). The existing `city` filter stays valid; no spec or design change is needed.
- Alternative-name representation: every result exposes `other_names` along with `name`, `city`, `formatted`, `address_line1` and `address_line2`. Ukrainian and Latin inputs resolve to the Latin `name` (for example Київ / Kyiv / Kiev -> `name=Kyiv`). No local synonym dictionary was added.
- Ambiguous matches: Львів returned 3 valid `city` results with distinct `place_id`, separated by `state` (Lviv Oblast, Dnipropetrovsk Oblast, Mykolaiv Oblast) and by raion in `formatted`; Одеса returned 2 (`Odesa, Ukraine` and `Odessa, TX, United States`). `DUPLICATE_PLACE_IDS: no` for every query. The disambiguation list can show country or region as the spec requires. These counts are observed snapshots from one run, not fixed expectations.
- Data-source attribution was present on every returned result: `© OpenStreetMap contributors`.

## 1.3 Spelling groups and place_id

- Київ / Kyiv / Kiev: `512a2790c82d863e4059f20c75b39a394940f00101f901ea6f060000000000c002089203044b796976`
- Львів / Lviv: `51dd4f7c6b1608384059a1664815c5eb4840f00101f90198021f0000000000c002089203044c766976`
- München / Munich: `51ac66e77e9826274059f9426dc08c114840f00101f901dcf3000000000000c002089203064d756e696368`

Result: `SPELLING_GROUPS_WITH_MATCH: 3/3`, `FILTERED_TOP_PLACE_ID_MATCH: yes` for all groups. No escalation to Review and no local dictionary are needed.

## 2.2 Credential handling

- `GEOAPIFY_API_KEY` is documented in tracked `.env.example` with an empty value; the key is loaded server-side only through `config.php`.
- IP/referrer restriction is not applicable to local CLI/development (owner decision 2026-11-28). It must be applied when the app is deployed to a hosting environment.
- Secret hygiene: `.env` is not tracked; only `.env.example` is tracked; no key-like literals exist in tracked files; the staged diff is empty. The agent did not read `.env`.

## 5.3 Live scenario walkthrough

Owner browser check (2026-11-28), reported behavior:

- Київ -> single match: the city was chosen immediately (`Kyiv — Ukraine`) with the hint that it is saved for the next step; no disambiguation list.
- Львів -> several matches: the disambiguation list was shown with region/country detail (`Lviv Oblast`, `Dnipropetrovsk Oblast`, `Mykolaiv Oblast`). Exact counts are observations, not fixed expectations.
- `вапвіапві` -> not-found: the not-found message echoed the original name and offered «Повторити пошук».

The owner additionally confirmed: the live attribution footer (`Powered by Geoapify` plus the data-source attribution) was visible; activating «Повторити пошук» re-submitted the original name with the loading state; and selecting a city did not trigger a second geocode request. With the controlled error/timeout/recovery checks above, all 5.3 scenarios are verified.

Automated controlled checks — `tests/live_recovery_test.php`, `ALL CHECKS PASSED`. They use a fixture key and an in-memory transport: no `.env`, no network, no real secret.

- Service error and timeout propagate to the request-error path; no demo fallback is used.
- Error messages contain no key, URL, `mock` token or «Демо-дані» label.
- Retry issues a fresh request with the submitted name, `type=city` and `limit=8`, then recovers without a cache.
- Invalid result types stay hidden after recovery, and attribution remains available.
- `index.php` maps provider failure to the neutral retryable UI state and never echoes raw provider text.

Pending owner confirmation: browser results for one/several matches, not-found with retry, attribution and selected-city handoff. Task 5.3 stays open until then.
