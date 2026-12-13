# Spec Delta

## ADDED Requirements

### Requirement: Search radius selection

The system SHALL offer a radius selector with the configured options (1, 3, 5 and 10 km) before requesting places and while reviewing a result. It SHALL show the current radius, SHALL NOT start a request when the value changes, and SHALL reset to the configured default (3 km) when a different city is chosen.

#### Scenario: Selector before the first request

- **WHEN** a city has been chosen and no places have been requested yet
- **THEN** the radius selector is shown with the default 3 km selected and no provider request is sent

#### Scenario: Changing the value alone

- **WHEN** the user changes the selected radius without submitting the request or refresh action
- **THEN** no provider request is made and the current list stays as it is

#### Scenario: Refresh keeps the radius

- **WHEN** the user requested places with 10 km and then refreshes the list
- **THEN** the refresh uses 10 km again

#### Scenario: New city resets the radius

- **WHEN** the user chooses a different city after using a non-default radius
- **THEN** the radius returns to the configured default

#### Scenario: Unoffered radius ignored

- **WHEN** a request carries a radius that is not one of the offered options
- **THEN** that value is ignored and the current or default radius is used instead

### Requirement: Radius applied to places requests

The system SHALL use the selected radius as the search area around the chosen city for each live places request. It SHALL store the radius with the current result set and a request that produces a new list SHALL clear the previous selection, its details and the category filter. In mock mode the same radius input SHALL be accepted and results SHALL stay local.

#### Scenario: Live request uses the selected radius

- **WHEN** a live-mode places request starts with 5 km selected
- **THEN** one Geoapify Places request is sent for a 5 km area around the chosen city

#### Scenario: New radius replaces the result set

- **WHEN** the user changes the radius and requests places again
- **THEN** the new rows replace the old list, and the previous selection, details and category filter are no longer shown

#### Scenario: Mock request stays local

- **WHEN** a mock-mode places request starts with any offered radius
- **THEN** results come from local fixtures and no external request is sent

## MODIFIED Requirements

### Requirement: Live Places query

In `live` mode the system SHALL request Geoapify Places with a bounded search area derived from the chosen city coordinates and the selected radius, an initial category set and a bounded result limit. In `mock` mode the same query inputs SHALL be represented by local fixtures and no external request SHALL be sent. Each activation SHALL issue at most one request.

#### Scenario: Live request issued

- **WHEN** a live-mode places request starts for a chosen city with known coordinates and a selected radius
- **THEN** one Geoapify Places request is sent with that radius around those coordinates, categories and a result limit

#### Scenario: Mock request stays local

- **WHEN** a mock-mode places request starts
- **THEN** results come from local fixtures and no external request is sent

#### Scenario: No caching

- **WHEN** the user activates the places request twice
- **THEN** each activation produces a fresh result path rather than a cached list
