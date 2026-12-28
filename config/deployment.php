<?php

return [
    // Render Free loses local files during restarts. Do not accept uploads
    // or create local backup archives on that starter deployment.
    'ephemeral_demo' => env('PORTFOLIO_EPHEMERAL_DEMO', false),
];
