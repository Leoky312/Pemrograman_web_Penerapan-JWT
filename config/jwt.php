<?php

return [
    'secret' => env('JWT_SECRET', env('APP_KEY', 'kost-griya-mandiri-jwt-secret-key-2026')),
    'ttl' => (int) env('JWT_TTL', 3600),
    'algo' => 'HS256',
    'cookie_name' => 'jwt_token',
];
