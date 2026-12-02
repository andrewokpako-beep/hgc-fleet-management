<?php
declare(strict_types=1);

// Exact browser origins allowed to submit authenticated FleetDesk actions.
// Set FLEET_PUBLIC_ORIGIN in the web server/PHP environment if the public URL changes.
$publicOrigin = trim((string)(getenv('FLEET_PUBLIC_ORIGIN') ?: 'https://princeserver.tail51bb0d.ts.net:10000'));

return array_values(array_unique(array_filter([
    $publicOrigin,
    'http://localhost',
    'http://127.0.0.1',
])));
