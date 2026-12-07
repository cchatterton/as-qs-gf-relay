# Changelog

All notable changes to AS QS GF Relay are recorded here.

## 0.1.11 - 2026-12-07

- Show a second cookie viewer table with Post ID, Post Type, and Post Name using the same column widths as the mapping table.
- Keep page history in a separate cookie so Gravity Forms submission clears relay values without clearing visited posts.
- Migrate page visits stored by earlier releases and let the viewer clear both cookies explicitly.

## 0.1.10 - 2026-12-07

- Clear the visitor cookie after a successful non-spam Gravity Forms submission when the submitted form has an enabled relay mapping with a stored value.
- Preserve the cookie for unrelated, disabled, and spam submissions, and prevent the submission request from recreating it.

## 0.1.9 - 2026-12-07

- Bold the cookie viewer title and table headings.

## 0.1.8 - 2026-12-07

- Keep cookie viewer cells on one line and shorten overflow with an ellipsis; hovering shows the full text, and clicking copies it.

## 0.1.7 - 2026-12-07

- Show First / Last, Key, and Value in three columns; click a key or value to copy it.
- Use one consistent 14px font across the cookie viewer.

## 0.1.6 - 2026-12-07

- Show first and latest keys and values as readable two-column rows, with a copy button for each Gravity Forms key.
- Stack mapping rows as cards on narrow screens.

## 0.1.5 - 2026-12-07

- Simplify the cookie viewer to one four-column Gravity Forms mapping table for query-string and server values, one setup instruction, and the clear-cookie button.

## 0.1.4 - 2026-12-07

- Show query-string and selected server values, including referrers, in separate first/latest tables on the cookie viewer.
- Record the page ID and visit date for the last 20 frontend page visits, preserving existing version 2 cookie observations.

## 0.1.3 - 2026-12-07

- Show first and latest Gravity Forms keys and values in four separate viewer columns.

## 0.1.2 - 2026-12-07

- Add a clear button to the anonymous cookie viewer so a test browser can start a fresh first/latest history.

## 0.1.1 - 2026-12-07

- Capture only frontend page requests and skip same-site admin referrers.
- Reset earlier cookie history that could contain admin or REST observations.
- Add an optional anonymous cookie viewer with readable JSON and Gravity Forms label mapping.

## 0.1.0 - 2026-11-30

- Added ordered query-string and selected server attribute capture in a first-party cookie.
- Added first and latest value population for Gravity Forms fields by Admin Field Label.
- Added a native WordPress settings page for capture choices.
