<?php

final class SessionCookieSecurity {
    public static function configure(): void {
        if (session_status() !== PHP_SESSION_NONE) return;
        $params = session_get_cookie_params();
        // FBP browser entry points require HTTPS; do not trust forwarded headers.
        $params['secure'] = true;
        $params['httponly'] = true;
        // Preserve an explicitly configured cross-site policy used by embeds.
        $params['samesite'] = $params['samesite'] ?: 'Lax';
        session_set_cookie_params($params);
    }
}
