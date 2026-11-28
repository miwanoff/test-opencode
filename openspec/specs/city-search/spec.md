# city-search Specification

## Purpose

Lets a user turn a typed Ukrainian or Latin city name into one validated city selection through a swappable city-data provider, with a built-in demo mode for local work and Geoapify Geocoding API for live data.

## Requirements

### Requirement: City name submission

The system SHALL accept a city name in Ukrainian or Latin script from an input field and start a city search when the user submits it.

#### Scenario: Submit a Ukrainian name

- **WHEN** the user enters "Київ" and submits
- **THEN** the system starts a city search for that name

#### Scenario: Submit a Latin name

- **WHEN** the user enters "Kyiv" and submits
- **THEN** the system starts a city search for that name

### Requirement: Provider modes

The system SHALL support two mutually exclusive data-provider modes selected by one non-secret setting: `mock` (default) and `live`. In `mock` mode it SHALL work without a credential, without a secret configuration file and without external API requests. Switching modes SHALL NOT change search logic, result states or interface behavior.

#### Scenario: Default mode is mock

- **WHEN** the application starts without a provider-mode override
- **THEN** mock mode is active and no secret configuration is loaded

#### Scenario: Mode switch to live

- **WHEN** the provider-mode setting is changed to `live`
- **THEN** the same interface uses the live provider without code or markup changes

### Requirement: Common provider contract

Both providers SHALL return the same internal payload shape: a `results` array whose entries carry `result_type`, `place_id`, `name`, country/region fields, coordinates and `datasource.attribution` when available. All validation, disambiguation and handoff SHALL consume only that shape.

#### Scenario: Interchangeable payloads

- **WHEN** equivalent searches are run through mock and live providers
- **THEN** both payloads expose the identical field set expected by downstream logic

#### Scenario: Failure signal

- **WHEN** a provider cannot return data
- **THEN** it signals an error instead of returning a partial or substituted payload

### Requirement: Demo labeling

In `mock` mode the system SHALL visibly label result areas with «Демо-дані» and SHALL NOT present demo records as Geoapify data. In `live` mode the attribution requirement below applies unchanged.

#### Scenario: Demo badge

- **WHEN** mock-mode results are displayed
- **THEN** the label «Демо-дані» is visible near those results

#### Scenario: No false attribution

- **WHEN** mock-mode results are displayed
- **THEN** no Geoapify attribution link is presented

### Requirement: Script matching via provider

The system SHALL rely on the active provider to match alternative scripts and spellings, for example Київ / Kyiv / Kiev. It SHALL NOT keep a production synonym dictionary; mock mode MAY use deterministic fixtures to simulate equivalent `place_id` values for verification.

#### Scenario: Live spellings resolve through Geoapify

- **WHEN** the live provider receives different spellings of the same city
- **THEN** the selected city has the same Geoapify `place_id` for equivalent spellings

#### Scenario: Mock spellings resolve through fixtures

- **WHEN** mock mode receives the fixture spellings of one city
- **THEN** the selected `place_id` is the same for each of those spellings

### Requirement: Provider query

In `live` mode the system SHALL query the Geoapify Geocoding API with the submitted name, `type=city` and a result limit of 8. In `mock` mode the same query shape SHALL be represented by local fixtures and no external request SHALL be sent.

#### Scenario: City-scoped live request issued

- **WHEN** a live-mode city search starts
- **THEN** a Geoapify Geocoding request is sent with the submitted name, `type=city` and `limit=8`

#### Scenario: Mock search stays local

- **WHEN** a mock-mode city search starts
- **THEN** the result comes from local fixtures and no external request is sent

### Requirement: Valid place type

The system SHALL treat only results whose `result_type` is confirmed as a populated city or town by verification task 1.2 as valid candidates. Until then, `city` is the default valid value; other, non-place and unknown values are hidden in both modes.

#### Scenario: Mixed result types

- **WHEN** a provider returns a city, a district and a county for a query
- **THEN** only the city is shown as a valid candidate

#### Scenario: Unknown place type

- **WHEN** a result has an empty or unrecognised `result_type`
- **THEN** that result is hidden

### Requirement: Single valid match

The system SHALL select the only valid match as the chosen city without asking the user to disambiguate.

#### Scenario: One city found

- **WHEN** a provider returns exactly one valid city or town
- **THEN** the system marks it as the chosen city

### Requirement: Ambiguous matches

The system SHALL present all valid matches returned within the configured limit as a selectable list and SHALL show country or region when the provider provides it.

#### Scenario: Several cities found

- **WHEN** a provider returns multiple valid cities
- **THEN** the user can choose one from a list showing country or region when available

### Requirement: Loading state

The system SHALL show a loading indication while a city search request is in flight.

#### Scenario: Request in progress

- **WHEN** a search has been submitted and the response has not arrived
- **THEN** a loading state is shown

### Requirement: No city found

The system SHALL show a clear not-found message and allow the user to retry when no valid city or town is returned.

#### Scenario: Empty valid result

- **WHEN** a provider returns no valid city or town
- **THEN** a "city not found" message and a retry action are shown

#### Scenario: Retry after no match

- **WHEN** the user activates retry after a not-found result
- **THEN** the original name is re-submitted and the loading state is shown

#### Scenario: Mock empty fixture

- **WHEN** mock mode receives the reserved empty-result fixture query
- **THEN** the not-found message and retry action are shown without an external request

### Requirement: Search error

The system SHALL show a clear request-error message and allow the user to retry when the active provider fails. In `live` mode a provider failure SHALL NOT be replaced by demo or fixture data.

#### Scenario: Provider unavailable

- **WHEN** a live provider request fails or returns an error
- **THEN** a request-error message and a retry action are shown

#### Scenario: Retry after error

- **WHEN** the user activates retry after a request error
- **THEN** the original name is re-submitted and the loading state is shown

#### Scenario: Mock error fixture

- **WHEN** mock mode receives the reserved provider-error fixture query
- **THEN** the request-error state and retry action are shown without substituting results

### Requirement: Attribution display

In `live` mode the system SHALL display the required Geoapify attribution link (`Powered by Geoapify`) and the data-source attribution from `datasource.attribution` near city-search results. In `mock` mode the demo label replaces the Geoapify link.

#### Scenario: Live results with attribution

- **WHEN** live-mode city-search results are shown
- **THEN** the Geoapify attribution link and the available data-source attribution are visible near those results

#### Scenario: Mock results with demo label

- **WHEN** mock-mode city-search results are shown
- **THEN** the «Демо-дані» label is visible and the Geoapify attribution link is absent

### Requirement: Selected city handoff

The system SHALL keep the user-selected provider result as the chosen city for the subsequent step and SHALL NOT start a places search in this capability.

#### Scenario: Selection retained

- **WHEN** the user chooses a city from a single match or from the disambiguation list
- **THEN** the chosen result is available to the next step without another city search
