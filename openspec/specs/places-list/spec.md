# places-list Specification

## Purpose

Lets a user request and review a simple list of interesting places for the city they already chose, using interchangeable mock and live data sources with mode-aware labeling and attribution.

## Requirements

### Requirement: Places request after city selection

The system SHALL offer an explicit action to request places only after a city has been chosen. Selecting a city SHALL NOT start a places request by itself, and requesting places SHALL reuse the chosen city without another city lookup.

#### Scenario: Action appears after selection

- **WHEN** a city is chosen as a single match or from the disambiguation list
- **THEN** a places-request action is shown for that city and no places request has been sent

#### Scenario: Request uses the chosen city

- **WHEN** the user activates the places-request action
- **THEN** the system requests places for the chosen city and issues no second city search

### Requirement: Places scoped to the chosen city

The system SHALL show places only for the currently chosen city. When a different city is chosen, previously shown places and any selected place SHALL NOT be presented as results for the new city.

#### Scenario: New city chosen

- **WHEN** the user chooses a different city after viewing places
- **THEN** the old places list and its selection are no longer shown for the new city

#### Scenario: Retry uses the same city

- **WHEN** the user retries a places request
- **THEN** the request targets the same chosen city

### Requirement: Provider modes for places

Places SHALL use the same non-secret provider-mode setting as city search: `mock` (default) and `live`. In `mock` mode the system SHALL work without a credential, a secret configuration file or external requests. Switching modes SHALL NOT change the places result states or interface behavior.

#### Scenario: Default mode stays mock

- **WHEN** the application starts without a provider-mode override and places are requested
- **THEN** results come from local fixtures and no secret configuration is loaded

#### Scenario: Mode switch to live

- **WHEN** the provider-mode setting is changed to `live` and places are requested
- **THEN** the same interface consumes live Geoapify Places data without markup or state-logic changes

### Requirement: Common places payload contract

Both providers SHALL return the same internal payload shape: a `results` array whose entries carry a place identifier, a name, a category and short information when available, coordinates and `datasource.attribution` when available. All mapping and display SHALL consume only that shape.

#### Scenario: Interchangeable payloads

- **WHEN** equivalent places requests are handled by the mock and live providers
- **THEN** both payloads expose the identical field set expected by downstream mapping

#### Scenario: Failure signal

- **WHEN** a places provider cannot return data
- **THEN** it signals an error instead of returning a partial or substituted list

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

### Requirement: Place rows

The system SHALL render one row per returned place with its name and, when provided, its category and short information. Optional fields that are absent SHALL be omitted rather than filled with placeholder data.

#### Scenario: Complete place data

- **WHEN** a result provides a name, a category and short information
- **THEN** the row shows all three values

#### Scenario: Sparse place data

- **WHEN** a result provides only a name
- **THEN** the row shows the name and omits the category and short information

### Requirement: Loading state for places

The system SHALL show a loading indication while a places request is in flight.

#### Scenario: Places request in progress

- **WHEN** a places request has been activated and the response has not arrived
- **THEN** a places loading state is shown

### Requirement: No places found

The system SHALL show a clear no-places message and a retry action when the provider returns no usable places.

#### Scenario: Empty result

- **WHEN** a places provider returns no usable places for the chosen city
- **THEN** a no-places message and a retry action are shown

#### Scenario: Mock empty fixture

- **WHEN** mock mode receives the reserved empty-places fixture
- **THEN** the no-places message and retry action are shown without an external request

### Requirement: Places request error

The system SHALL show a clear request-error message and a retry action when the active provider fails. In `live` mode a provider failure SHALL NOT be replaced by mock or fixture data.

#### Scenario: Provider unavailable

- **WHEN** a live places request fails or returns an error
- **THEN** a request-error message and a retry action are shown

#### Scenario: Mock error fixture

- **WHEN** mock mode receives the reserved places-error fixture
- **THEN** the request-error state and retry action are shown without substituting results

### Requirement: Place row selection

The system SHALL let the user select one row from the list and SHALL keep that selection visible in the list. Selecting a row SHALL show details for that place on the same results page and SHALL NOT open a separate detail page or navigate away from the results.

#### Scenario: Select a row

- **WHEN** the user activates a place row
- **THEN** that row is visibly marked as selected, details for that place are shown on the same page, and the places list remains on screen

#### Scenario: Replace a selection

- **WHEN** the user activates a different row
- **THEN** only the newly selected row is marked as selected and the details block shows the newly selected place

### Requirement: Selected place details

The system SHALL show a details block for the selected place on the same results page using only data already present in the current places response. It SHALL show the place name and, when available, categories, address and coordinates. Absent fields SHALL be omitted without placeholder values.

#### Scenario: Complete place details

- **WHEN** the selected place has a name, categories, address and coordinates
- **THEN** the details block shows all of those values

#### Scenario: Sparse place details

- **WHEN** the selected place has only a name
- **THEN** the details block shows the name and omits the absent fields without placeholders

#### Scenario: No additional provider request

- **WHEN** the user selects a place row or views its details
- **THEN** no additional provider request is made

### Requirement: Details follow current selection

The details block SHALL reflect only the current selection and the current result set. It SHALL be removed when the selection is cleared, when places are requested again, or when another city is chosen, so details from an earlier place or city are never presented.

#### Scenario: Refresh clears details

- **WHEN** a places request is repeated and the list is replaced
- **THEN** the previous selection and its details are no longer shown

#### Scenario: New city clears details

- **WHEN** the user chooses a different city after viewing place details
- **THEN** details from the previous city are no longer shown

### Requirement: Places attribution display

In `live` mode the system SHALL display the required Geoapify attribution link (`Powered by Geoapify`) and available `datasource.attribution` near places results. In `mock` mode the demo label SHALL replace the Geoapify link.

#### Scenario: Live places with attribution

- **WHEN** live-mode places results are shown
- **THEN** the Geoapify attribution link and any available data-source attribution are visible near those results

#### Scenario: Mock places with demo label

- **WHEN** mock-mode places results are shown
- **THEN** the «Демо-дані» label is visible and the Geoapify attribution link is absent

### Requirement: Category filter for places

The system SHALL let the user filter the current places list by one configured category, with an option to show all places. Filtering SHALL use only the rows already loaded and SHALL NOT issue another provider request. A place SHALL match when one of its categories equals the selected category or is a subcategory of it.

#### Scenario: Filter narrows the list

- **WHEN** the user selects a category and the loaded places include matches
- **THEN** only the matching rows are shown and the active filter is visibly marked

#### Scenario: Show all places

- **WHEN** the user selects the show-all option
- **THEN** every row from the current result set is shown and no category filter is marked active

#### Scenario: Subcategory matches

- **WHEN** a loaded place has a category that is a subcategory of the selected category
- **THEN** that place is included in the filtered list

#### Scenario: No matching places

- **WHEN** no loaded place matches the selected category
- **THEN** a no-matching message and a reset action are shown instead of an empty list

### Requirement: Filter scope and selection

The active filter SHALL belong to the current result set. It SHALL be cleared when places are requested again or another city is chosen. Selecting a filter that excludes the currently selected place SHALL clear that selection and its details.

#### Scenario: Excluded selection cleared

- **WHEN** the user selects a filter that excludes the currently selected place
- **THEN** that place is no longer marked selected and its details are removed

#### Scenario: Matching selection kept

- **WHEN** the user selects a filter that includes the currently selected place
- **THEN** the selection and its details remain

#### Scenario: Refresh clears filter

- **WHEN** the user requests places again
- **THEN** the previous filter is no longer active and all newly returned rows are shown

#### Scenario: New city clears filter

- **WHEN** the user chooses another city after using a filter
- **THEN** the filter is not carried over to the new city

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

### Requirement: Result count selection

The system SHALL offer a result-count selector with the configured options (12, 30 and 50 places) before requesting places and while reviewing a result. It SHALL show the current count, SHALL NOT start a request when the value changes, and SHALL reset to the configured default (30) when a different city is chosen.

#### Scenario: Selector before the first request

- **WHEN** a city has been chosen and no places have been requested yet
- **THEN** the result-count selector is shown with the default 30 selected and no provider request is sent

#### Scenario: Changing the value alone

- **WHEN** the user changes the selected count without submitting the request or refresh action
- **THEN** no provider request is made and the current list stays as it is

#### Scenario: Refresh keeps the count

- **WHEN** the user requested places with 50 and then refreshes the list
- **THEN** the refresh uses 50 again

#### Scenario: New city resets the count

- **WHEN** the user chooses a different city after using a non-default count
- **THEN** the count returns to the configured default

#### Scenario: Unoffered count ignored

- **WHEN** a request carries a count that is not one of the offered options
- **THEN** that value is ignored and the current or default count is used instead

### Requirement: Result count applied to places requests

The system SHALL use the selected result count as the Places `limit` for each live places request. It SHALL store the count with the current result set, and a request that produces a new list SHALL clear the previous selection, its details and the category filter. In mock mode the same count input SHALL be accepted and results SHALL stay local.

#### Scenario: Live request uses the selected count

- **WHEN** a live-mode places request starts with 50 selected
- **THEN** one Geoapify Places request is sent with a limit of 50 for the chosen area

#### Scenario: New count replaces the result set

- **WHEN** the user changes the count and requests places again
- **THEN** the new rows replace the old list, and the previous selection, details and category filter are no longer shown

#### Scenario: Mock request stays local

- **WHEN** a mock-mode places request starts with any offered count
- **THEN** results come from local fixtures and no external request is sent
