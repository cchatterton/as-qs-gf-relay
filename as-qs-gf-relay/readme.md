# AS QS GF Relay

Author: AlphaSys  
Version: 0.1.11<br>
Status: Beta

## Purpose

Records query-string attributes and selected PHP `$_SERVER` attributes in a first-party visitor cookie, then populates enabled Gravity Forms fields with the first or latest value for a name.

## Setup

1. Install and activate the ZIP in WordPress.
2. Open **Settings → AS QS GF Relay**. Query-string capture and `HTTP_REFERER` capture are on initially. Select any other server attributes needed and save.
3. In Gravity Forms, enable **Allow field to be populated dynamically** for each destination field and enter a Parameter Name. Set its **Admin Field Label** using the names below.
4. Exclude pages with these forms from full-page caching. Gravity Forms performs this population in PHP.
5. To inspect data from an anonymous test browser, enable **Allow visitors to view their own decoded cookie for testing**. Open the **Open cookie viewer** link on that browser, or navigate to `/wp-admin/admin-ajax.php?action=asqgfr_view`. The viewer can clear that browser's relay and page-history cookies. Disable the viewer when testing is finished.

| Admin Field Label | Value |
| --- | --- |
| `qs_value_1` | First observed `?value=` |
| `qs_value_0` | Latest observed `?value=` |
| `server_http_referer_1` | First observed `$_SERVER['HTTP_REFERER']` |
| `server_http_referer_0` | Latest observed `$_SERVER['HTTP_REFERER']` |

The prefix is `qs_` or `server_`, followed by the exact query key or the server key, followed by `_1` or `_0`. Query keys are case-sensitive. Server keys are case-insensitive in the Admin Field Label. A missing observation leaves the field's current population value intact. A current page's query and server attributes are captured before the form is rendered.

After a successful non-spam Gravity Forms submission, the plugin clears that browser's relay cookie if the submitted form has an enabled dynamic population field with a valid relay Admin Field Label and a stored nonempty cookie value. The submission request cannot recreate the relay cookie after clearing. The separate page-history cookie remains. Unrelated forms, disabled mappings, and failed submissions leave the relay cookie in place.

## Data and limits

The `as_qs_gf_relay` cookie is first-party, `HttpOnly`, `SameSite=Lax`, and expires 90 days after the latest captured attribute. It stores ordered query-string and selected server observations. The separate `as_qs_gf_relay_history` cookie stores the last 20 frontend post visits with ID, post type, post name (slug), and visit time. It is also `HttpOnly`, `SameSite=Lax`, and lasts 90 days after the latest visit. Earlier page IDs and visit dates migrate into it. PHP percent-encodes JSON in cookie headers; the viewer displays the first and latest attribute values and page history. No external service receives the data. Repeated query keys are recorded in URL order and values are truncated to 200 characters. Query keys longer than 80 bytes and empty keys are ignored.

Capture runs only for frontend page requests. WordPress admin, REST and editor preview requests are not captured. Same-site `wp-admin` referrers are ignored when a visitor opens a frontend page from the editor. Version 0.1.1 discards earlier cookie history because the plugin cannot identify which old observations came from admin or REST requests.

The relay cookie is capped at 40 attribute observations and about 3.5 KB encoded. Its trimming removes middle observations first so the first and latest values for each retained name remain available. If too many different names remain, it removes the oldest name and all its observations. The history cookie keeps up to 20 visits and about 3.5 KB encoded, dropping oldest visits first. Existing version 2 attribute history is retained when the relay cookie is upgraded. No database tables are created.

Server choices are `HTTP_REFERER`, `REQUEST_URI`, `HTTP_USER_AGENT`, `HTTP_ACCEPT_LANGUAGE`, and `REMOTE_ADDR`. Referrer can contain a query string; IP and browser data may be personal data. Site administrators should enable only the data they need and align their privacy notice and consent setup with their site requirements. Disabling a capture source stops future observations; previously captured values remain until the cookie expires or is cleared by the visitor.

The optional public viewer shows only the cookies sent by the requesting browser. It uses no login, sends no external requests and returns a no-store response from WordPress's uncached AJAX endpoint. The first table maps First / Last, Key, and Value for Gravity Forms. The second shows Post ID, Post Type, and Post Name, with the same column widths. Post Name is the WordPress slug. Long content stays on one line with an ellipsis. The page has one setup instruction and a nonce-protected button that clears both cookies. It uses one 14px font throughout, with a bold title and table headings. On narrow screens, rows stack as cards. The viewer is disabled by default and should be enabled only for testing.

## Compatibility

Requires WordPress 7.0 and PHP 7.4 or newer. Gravity Forms is optional for activation but required for field population. The AlphaSys Update Controller integration is optional for normal operation. The settings page uses native WordPress controls in Author Branded mode.
