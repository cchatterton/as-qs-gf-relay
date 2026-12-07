# Plugin specification

Author: AlphaSys  
Branding Mode: Author Branded  
Plugin Name: AS QS GF Relay  
Plugin Slug: as-qs-gf-relay  
Prefix: asqgfr  
Text Domain: as-qs-gf-relay  
GitHub owner: cchatterton  
GitHub repository: as-qs-gf-relay  
Main plugin file: as-qs-gf-relay/as-qs-gf-relay.php  
Release ZIP asset: as-qs-gf-relay.zip  
Update URI: https://github.com/cchatterton/as-qs-gf-relay  
Catalogue ID: as-qs-gf-relay  
Controller integration contract: AlphaSys Controller API 1

Capture all scalar query-string occurrences in URL order on frontend pages when query capture is enabled. Capture only selected, allowlisted `$_SERVER` keys. Exclude admin, REST, previews and same-site admin referrers. Store observations in a first-party visitor cookie. For Gravity Forms fields with dynamic population enabled, interpret Admin Field Labels `qs_<key>_1` and `server_<key>_1` as the first observed value, and the corresponding `_0` labels as the latest. Missing values preserve Gravity Forms' current value. Preserve first/latest values for each retained key when trimming the cookie. An optional anonymous viewer displays each browser's decoded JSON and ready-to-copy labels for testing.
