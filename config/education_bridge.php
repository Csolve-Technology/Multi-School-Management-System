<?php

// Keep identifiers as canonical decimal strings. Never cast malformed entries to user IDs.
$operators = static function ($value, string $pattern): array {
    if (!is_string($value)) {
        return [];
    }

    return array_values(preg_grep($pattern, array_map('trim', explode(',', $value))));
};

return [
    'enabled' => env('ZONE_INTEGRATION_ENABLED', false) === true,
    'directory' => env('ZONE_CONNECTOR_DIR', ''),
    'operators' => $operators(env('ZONE_CITY_OPERATORS', ''), '/^[1-9][0-9]*$/D'),
    'schools' => $operators(env('ZONE_SCHOOL_OPERATORS', ''), '/^[1-9][0-9]*:[1-9][0-9]*$/D'),
    'connector' => 'scripts/zone/connector/Inbox.php',
];
