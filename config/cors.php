<?php

/*
| Cross-origin access for the read-only marketing-website feed (ADR-011).
| Only GET requests under api/v1/website are shared. Set
| CORS_ALLOWED_ORIGINS to the website origin(s), comma separated, to lock
| it down; "*" (the default) is safe because the feed is public data and
| never uses cookies.
*/

$origins = array_values(array_filter(array_map(
    'trim',
    explode(',', (string) env('CORS_ALLOWED_ORIGINS', '*')),
)));

return [

    'paths' => ['api/v1/website/*'],

    'allowed_methods' => ['GET'],

    'allowed_origins' => $origins === [] ? ['*'] : $origins,

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => ['ETag'],

    'max_age' => 600,

    'supports_credentials' => false,

];
