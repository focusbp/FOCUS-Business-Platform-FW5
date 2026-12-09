<?php

final class HttpResponseSecurity {
    /** Reuse the deployment's explicit HTTPS host/TLS-peer inventory, not forwarded headers. */
    public static function hstsAllowed(array $server, array $deployment): bool {
        $host = strtolower((string)($server['HTTP_HOST'] ?? ''));
        if (!preg_match('/^[a-z0-9.-]+$/D', $host)) return false;
        $test = in_array($host, $deployment['test']['hosts'] ?? [], true);
        $config = $deployment[$test ? 'test' : 'production'] ?? [];
        if (!in_array($host, $config['hosts'] ?? [], true)) return false;
        $tls = in_array(strtolower((string)($server['HTTPS'] ?? $server['REDIRECT_HTTPS'] ?? '')), ['on', '1'], true);
        $peer = (string)($server['REMOTE_ADDR'] ?? '');
        return $tls || ($peer !== '' && in_array($peer, $config['tls_peers'] ?? [], true));
    }

    public static function apply(): void {
        header('X-Content-Type-Options: nosniff');
        // This inventory already declares HTTPS-only origins and TLS-terminating peers.
        // Unconfigured applications remain nosniff-only until their host is enrolled.
        $file = dirname(__DIR__, 2) . '/classes/app/passkey/config.php';
        if (!is_file($file)) return;
        try {
            $deployment = require $file;
            if (is_array($deployment) && self::hstsAllowed($_SERVER, $deployment)) {
                // Initial rollout: one day, exact host only; no subdomains or preload.
                header('Strict-Transport-Security: max-age=86400');
            }
        } catch (Throwable $error) {
            // Invalid optional deployment configuration must not break public/API responses.
            error_log('HttpResponseSecurity: HTTPS deployment configuration unavailable');
        }
    }
}
