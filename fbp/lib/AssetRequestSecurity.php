<?php

final class AssetRequestSecurity {
    public static function valid($name): bool {
        return is_string($name) && preg_match('/\A[A-Za-z_][A-Za-z0-9_]*\z/D', $name) === 1;
    }

    public static function reject(): void {
        http_response_code(404);
        header('Content-Type: text/plain; charset=UTF-8');
        header('X-Content-Type-Options: nosniff');
        echo 'Not Found';
        exit;
    }

    public static function initialize(): void {
        ini_set('display_errors', '0');
        require_once __DIR__ . '/HttpResponseSecurity.php';
        HttpResponseSecurity::apply();
        header('X-Content-Type-Options: nosniff');
        set_exception_handler(static function (Throwable $error): void {
            self::reject();
        });
    }
}
