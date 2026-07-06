<?php

return [
    'secret' => env('BRANCH_ACCESS_SECRET'),
    'token_ttl' => env('BRANCH_ACCESS_TOKEN_TTL', 90),
];
