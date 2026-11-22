<?php

/** Public legacy routes, evaluated before the implicit login route. */
final class RewriteRouter {
    public static function path(string $path): string {
        $path = rawurldecode($path);
        if ($path === '' || $path[0] !== '/' || preg_match('/[\x00-\x20\x7f?#\\\\]/', $path)
            || str_contains($path, '//') || preg_match('#/(?:\.|\.\.)(?:/|$)#', $path)) {
            throw new InvalidArgumentException('Invalid public path');
        }
        return $path === '/' ? '/' : rtrim($path, '/');
    }

    public static function configuration(string $hosts, string $csv): array {
        $names = preg_split('/[\s,]+/', trim($hosts), -1, PREG_SPLIT_NO_EMPTY);
        foreach ($names as &$name) {
            $name = strtolower($name);
            if (!preg_match('/^[a-z0-9](?:[a-z0-9.-]*[a-z0-9])?(?::[0-9]+)?$/D', $name)) {
                throw new InvalidArgumentException('Invalid public host');
            }
        }
        unset($name);
        $routes = [];
        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $csv);
        rewind($stream);
        try {
            while (($row = fgetcsv($stream, 0, ',', '"', '')) !== false) {
                if ($row === [null]) continue;
                if (count($row) !== 3) throw new InvalidArgumentException('CSV requires path,destination,enabled');
                [$source, $destination, $enabled] = array_map('trim', $row);
                $source = self::path($source);
                if ($source === '/' || preg_match('#^/(?:fbp|app|images|classes|\.well-known)(?:/|$)#i', $source)
                    || str_contains($source, '*')) throw new InvalidArgumentException('Reserved public path');
                if (!preg_match('#^public_pages\*[A-Za-z][A-Za-z0-9_]*(?:\?[^\s\x00-\x1f\x7f\#]*)?$#D', $destination)
                    || !in_array($enabled, ['0', '1'], true)) {
                    throw new InvalidArgumentException('Invalid public destination or enabled value');
                }
                if (isset($routes[$source])) throw new InvalidArgumentException('Duplicate public path');
                $routes[$source] = ['destination' => $destination, 'enabled' => (int) $enabled];
            }
        } finally {
            fclose($stream);
        }
        return ['hosts' => implode("\n", array_unique($names)), 'csv' => $csv,
            'routes' => json_encode($routes, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)];
    }

    public static function apacheCondition(array $configuration): string {
        $hosts = preg_split('/\s+/', trim((string) ($configuration['hosts'] ?? '')), -1, PREG_SPLIT_NO_EMPTY);
        $patterns = array_map(static fn(string $host): string => preg_quote($host, '#'), $hosts);
        return 'RewriteCond %{HTTP_HOST} '.($patterns ? '^(?:'.implode('|', $patterns).')$ [NC]' : '^$');
    }

    public function __construct(private array $configuration) {}

    /** Returns null for requests owned by the existing dispatcher. */
    public function resolve(array $server, array $post, string $basePath): ?array {
        require_once __DIR__.'/../../lib/NotFoundResponse.php';
        if (!NotFoundResponse::acceptsHtml($server, $post, '')
            || !in_array(strtolower((string) ($server['HTTP_HOST'] ?? '')),
                explode("\n", (string) ($this->configuration['hosts'] ?? '')), true)) return null;
        $raw = explode('?', (string) ($server['REQUEST_URI'] ?? ''), 2)[0];
        $prefix = rtrim($basePath, '/');
        if ($prefix !== '' && !str_starts_with($raw, $prefix.'/')) return null;
        $raw = substr($raw, strlen($prefix));
        try { $path = self::path($raw); }
        catch (InvalidArgumentException $e) { return ['status' => 404]; }
        if ($path === '/') {
            $rootClass = $this->configuration['rewrite_rule_root'] ?? '';
            $rootFunction = $this->configuration['rewrite_rule_function'] ?? '';
            if ($rootClass === 'public_pages' && preg_match('/^[A-Za-z][A-Za-z0-9_]*$/D', $rootFunction)) {
                return ['status' => 200, 'class' => $rootClass, 'function' => $rootFunction];
            }
            return null;
        }
        if (str_contains($path, '*')
            || preg_match('#^/(?:fbp|app|images|classes|\.well-known)(?:/|$)#i', $path)
            || in_array($path, ['/robots.txt', '/favicon.ico'], true)) return null;
        $routes = json_decode((string) ($this->configuration['routes'] ?? '{}'), true, 512, JSON_THROW_ON_ERROR);
        $route = $routes[$path] ?? [];
        if (($route['enabled'] ?? 0) !== 1) return ['status' => 404];
        return ['status' => 301, 'destination' => $route['destination']];
    }
}
