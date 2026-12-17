<?php

use Minishlink\WebPush\{WebPush,Subscription};

class WebPushTransport {
    public static function load(): void {
        if (PHP_VERSION_ID < 80200 || !extension_loaded('curl') || !extension_loaded('openssl') || !extension_loaded('mbstring')) {
            throw new RuntimeException('Web Push requires PHP 8.2+, curl, openssl and mbstring.');
        }
        require_once __DIR__.'/../lib_ext/webpush/vendor/autoload.php';
    }
    public static function validate(array $sub): array {
        $endpoint = $sub['endpoint'] ?? '';
        // Accept browser push service endpoints only. Never follow redirects.
        if (!is_string($endpoint) || strlen($endpoint) > 2048 ||
            !preg_match('~^https://(?:fcm\.googleapis\.com|(?:[a-z0-9-]+\.)*push\.services\.mozilla\.com|(?:[a-z0-9-]+\.)*push\.apple\.com|(?:[a-z0-9-]+\.)*notify\.windows\.com)/[A-Za-z0-9:_/?&=.%+-]+$~D', $endpoint)) {
            throw new InvalidArgumentException('無効な配信先です。');
        }
        $keys = [];
        foreach (['p256dh' => 65,'auth' => 16] as $key => $size) {
            $v = $sub['keys'][$key] ?? '';
            if (!is_string($v) || !preg_match('/^[a-zA-Z0-9_-]{20,90}$/D', $v)
                || strlen($raw = base64_decode(strtr($v, '-_', '+/'), true)) !== $size || ($key === 'p256dh' && $raw[0] !== "\x04")) {
                throw new InvalidArgumentException('端末鍵が不正です。');
            }
            $keys[$key] = $v;
        }
        return ['endpoint' => $endpoint,'keys' => $keys,'contentEncoding' => 'aes128gcm'];
    }
    protected function options(): array {
        return [];
    }
    public function deliver(array $sub, array $payload, array $auth, int $ttl): int {
        self::load();
        $client = new WebPush(['VAPID' => $auth], [], 10, ['allow_redirects' => false,'connect_timeout' => 4] + $this->options(), new Psr\Log\NullLogger());
        $report = $client->sendOneNotification(
            Subscription::create(self::validate($sub)),
            json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ['TTL' => $ttl]
        );
        return $report->getResponse()?->getStatusCode() ?? 0;
    }
}
