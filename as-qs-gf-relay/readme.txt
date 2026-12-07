=== AS QS GF Relay ===
Tags: gravity-forms, attribution, query-string, forms
Requires at least: 7.0
Stable tag: 0.1.11
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Captures request attributes in a cookie and populates Gravity Forms fields from their first or latest observed values.

== Description ==

AS QS GF Relay captures query-string attributes and selected server attributes in a first-party visitor cookie. Gravity Forms fields with dynamic population enabled can use Admin Field Labels such as qs_value_1 (first ?value=) and qs_value_0 (latest ?value=). Server attributes use labels such as server_http_referer_1 and server_http_referer_0.

After a successful non-spam submission, the relay cookie is cleared if the submitted form has an enabled relay mapping with a stored value. A separate page-history cookie keeps the last 20 frontend post visits, including post ID, post type, and post name (slug).

No external service receives the captured data. The cookie is HttpOnly, SameSite=Lax and lasts 90 days after the latest captured request. Site administrators can configure capture under Settings > AS QS GF Relay.

== Installation ==

1. Upload and activate the plugin ZIP.
2. Choose capture sources under Settings > AS QS GF Relay.
3. Enable dynamic population and enter a Parameter Name on each Gravity Forms destination field.
4. Set the Admin Field Label to the desired qs_ or server_ name ending in _1 or _0.
5. Exclude form pages from full-page caching so PHP can populate fields.
6. For anonymous testing, enable the cookie viewer in plugin settings and open /wp-admin/admin-ajax.php?action=asqgfr_view on the site.

== Changelog ==

= 0.1.11 =
* Add a page-history table and keep its cookie when a Gravity Forms submission clears relay values.
* Migrate earlier page visits and let the viewer clear both cookies.

= 0.1.10 =
* Clear the visitor cookie after a successful non-spam submission of a form using a stored relay value.

= 0.1.9 =
* Bold the cookie viewer title and table headings.

= 0.1.8 =
* Keep cookie viewer cells on one line with an ellipsis for long content; full text remains available on hover and copy.

= 0.1.7 =
* Show First / Last, Key, and Value in three columns, with click-to-copy keys and values and one 14px font.

= 0.1.6 =
* Show first and latest mappings as readable key/value rows with copy buttons and a compact mobile layout.

= 0.1.5 =
* Simplify the cookie viewer to one query-string and server mapping table with a clear-cookie button.

= 0.1.4 =
* Show query-string and server values in separate first/latest tables in the cookie viewer.
* Record the page ID and visit date for the last 20 frontend page visits.

= 0.1.3 =
* Show first and latest Gravity Forms keys and values in four separate viewer columns.

= 0.1.2 =
* Add a clear button to the anonymous cookie viewer for resetting that browser's relay history.

= 0.1.1 =
* Capture only frontend pages, excluding admin, REST and editor previews.
* Ignore same-site admin referrers and reset older mixed-history cookies.
* Add an optional anonymous viewer with decoded JSON and copyable Gravity Forms labels.

= 0.1.0 =
* Initial release with query-string and selected server attribute capture, first/latest lookup, and Gravity Forms population.
