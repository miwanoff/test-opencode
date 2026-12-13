# Spec Delta

## ADDED Requirements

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
