# Spec Delta

## ADDED Requirements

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
