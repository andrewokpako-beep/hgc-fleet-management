<?php
declare(strict_types=1);

function fleet_cert_same_origin_post_allowed(): bool
{
    $normalizeOrigin = static function (string $url): ?string {
        $parts = parse_url(trim($url));
        if (!is_array($parts) || !isset($parts['scheme'], $parts['host']) || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])) return null;
        if (isset($parts['path']) && $parts['path'] !== '' && $parts['path'] !== '/') return null;
        $scheme = strtolower((string)$parts['scheme']);
        $host = strtolower(rtrim((string)$parts['host'], '.'));
        if (!in_array($scheme, ['http', 'https'], true) || $host === '') return null;
        $port = isset($parts['port']) ? (int)$parts['port'] : null;
        if ($port !== null && ($port < 1 || $port > 65535)) return null;
        if (($scheme === 'https' && $port === 443) || ($scheme === 'http' && $port === 80)) $port = null;
        $authority = str_contains($host, ':') ? '['.$host.']' : $host;
        return $scheme.'://'.$authority.($port === null ? '' : ':'.$port);
    };

    $origin = (string)($_SERVER['HTTP_ORIGIN'] ?? '');
    if ($origin === '') {
        $referer = (string)($_SERVER['HTTP_REFERER'] ?? '');
        $parts = parse_url($referer);
        if (is_array($parts) && isset($parts['scheme'], $parts['host'])) {
            $host = (string)$parts['host'];
            if (str_contains($host, ':') && !str_starts_with($host, '[')) $host = '['.$host.']';
            $origin = strtolower((string)$parts['scheme']).'://'.$host.(isset($parts['port']) ? ':'.(int)$parts['port'] : '');
        }
    }

    $configuredOrigins = require __DIR__.'/allowed-origins.php';
    $requestOrigin = $normalizeOrigin($origin);
    if ($requestOrigin === null || !is_array($configuredOrigins)) return false;
    foreach ($configuredOrigins as $configuredOrigin) {
        if (is_string($configuredOrigin) && ($allowedOrigin = $normalizeOrigin($configuredOrigin)) !== null && hash_equals($allowedOrigin, $requestOrigin)) return true;
    }
    return false;
}
