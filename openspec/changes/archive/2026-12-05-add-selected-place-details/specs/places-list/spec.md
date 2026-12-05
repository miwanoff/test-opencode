# Spec Delta

## MODIFIED Requirements

### Requirement: Place row selection

The system SHALL let the user select one row from the list and SHALL keep that selection visible in the list. Selecting a row SHALL show details for that place on the same results page and SHALL NOT open a separate detail page or navigate away from the results.

#### Scenario: Select a row

- **WHEN** the user activates a place row
- **THEN** that row is visibly marked as selected, details for that place are shown on the same page, and the places list remains on screen

#### Scenario: Replace a selection

- **WHEN** the user activates a different row
- **THEN** only the newly selected row is marked as selected and the details block shows the newly selected place

## ADDED Requirements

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
