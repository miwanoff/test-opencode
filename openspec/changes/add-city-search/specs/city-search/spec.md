# Spec Delta

## Purpose

Lets a user turn a typed Ukrainian or Latin city name into one validated city selection using Geoapify Geocoding API, with clear loading, not-found, error and disambiguation states and required attribution before any places lookup.

## ADDED Requirements

### Requirement: City name submission

The system SHALL accept a city name in Ukrainian or Latin script from an input field and start a city search when the user submits it.

#### Scenario: Submit a Ukrainian name

- **WHEN** the user enters "Київ" and submits
- **THEN** the system starts a city search for that name

#### Scenario: Submit a Latin name

- **WHEN** the user enters "Kyiv" and submits
- **THEN** the system starts a city search for that name

### Requirement: Script matching via provider

The system SHALL rely on Geoapify to match alternative scripts and spellings, for example Київ / Kyiv / Kiev, and SHALL NOT keep a local synonym dictionary.

#### Scenario: Equivalent spellings resolve through Geoapify

- **WHEN** the user submits different spellings of the same city
- **THEN** the selected city is the same Geoapify place_id for all equivalent spellings, as reported by Geoapify

### Requirement: Provider query

The system SHALL query the Geoapify Geocoding API with the submitted name, using `type=city` and a result limit of 8.

#### Scenario: City-scoped request issued

- **WHEN** a city search starts
- **THEN** a Geoapify Geocoding request is sent with the submitted name, `type=city` and `limit=8`

### Requirement: Valid place type

The system SHALL treat only results whose `result_type` is confirmed as a populated city or town by verification task 1.2 as valid candidates. Until then, `city` is the default valid value; other, non-place and unknown values are hidden.

#### Scenario: Mixed result types

- **WHEN** Geoapify returns a city, a district and a county for a query
- **THEN** only the city is shown as a valid candidate

#### Scenario: Unknown place type

- **WHEN** a result has an empty or unrecognised `result_type`
- **THEN** that result is hidden

### Requirement: Single valid match

The system SHALL select the only valid match as the chosen city without asking the user to disambiguate.

#### Scenario: One city found

- **WHEN** Geoapify returns exactly one valid city or town
- **THEN** the system marks it as the chosen city

### Requirement: Ambiguous matches

The system SHALL present all valid matches returned within the configured limit as a selectable list and SHALL show country or region when Geoapify provides it.

#### Scenario: Several cities found

- **WHEN** Geoapify returns multiple valid cities
- **THEN** the user can choose one from a list showing country or region when available

### Requirement: Loading state

The system SHALL show a loading indication while a city search request is in flight.

#### Scenario: Request in progress

- **WHEN** a search has been submitted and the response has not arrived
- **THEN** a loading state is shown

### Requirement: No city found

The system SHALL show a clear not-found message and allow the user to retry when no valid city or town is returned.

#### Scenario: Empty valid result

- **WHEN** Geoapify returns no valid city or town
- **THEN** a "city not found" message and a retry action are shown

#### Scenario: Retry after no match

- **WHEN** the user activates retry after a not-found result
- **THEN** the original name is re-submitted and the loading state is shown

### Requirement: Search error

The system SHALL show a clear request-error message and allow the user to retry when the Geoapify request fails.

#### Scenario: Provider unavailable

- **WHEN** the Geoapify request fails or returns an error
- **THEN** a request-error message and a retry action are shown

#### Scenario: Retry after error

- **WHEN** the user activates retry after a request error
- **THEN** the original name is re-submitted and the loading state is shown

### Requirement: Attribution display

The system SHALL display the required Geoapify attribution link (`Powered by Geoapify`) and the data-source attribution from `datasource.attribution` near the city-search results.

#### Scenario: Results with attribution

- **WHEN** city-search results are shown
- **THEN** the Geoapify attribution link and the available data-source attribution are visible near those results

### Requirement: Selected city handoff

The system SHALL keep the user-selected Geoapify result as the chosen city for the subsequent step and SHALL NOT start a places search in this capability.

#### Scenario: Selection retained

- **WHEN** the user chooses a city from a single match or from the disambiguation list
- **THEN** the chosen result is available to the next step without another city search
