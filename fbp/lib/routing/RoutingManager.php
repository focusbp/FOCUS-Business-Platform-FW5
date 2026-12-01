<?php
namespace FBP\Routing;
require_once __DIR__.'/DefaultURLFormater.php';
require_once __DIR__.'/DefaultRewrite.php';
final class RoutingManager {
    public static function validate(array $setting, string $classes): void {
        if (!in_array((string)($setting['url_format'] ?? 0), ['0', '1', ''], true)) throw new \InvalidArgumentException('Invalid URL Format');
        if ((int)($setting['url_format'] ?? 0) !== 1) return;
        foreach (['routing', 'url_formater', 'rewrite'] as $name) {
            $file = $classes.'/'.$name.'/'.$name.'.php';
            if (!is_file($file)) throw new \RuntimeException('Custom URL Format requires '.$name.'/'.$name.'.php');
            require_once $file;
        }
        if (!is_subclass_of('url_formater', URLFormater::class) || !is_subclass_of('rewrite', Rewrite::class)
            || !is_callable(['routing', 'publicTargets'])) throw new \RuntimeException('Invalid custom routing classes');
    }
    public static function protectedPath(string $path): bool {
        $path = ltrim(rawurldecode($path), '/');
        return preg_match('~^(?:fbp|fw4|classes|app|images|api|mcp|oauth|\.well-known)(?:/|$)~i', $path) === 1
            || str_contains($path, '*') || str_contains($path, '..') || str_contains($path, '\\');
    }
    public static function url(array $setting, string $classes, $class, $function, $params, $options): string {
        $default = new DefaultURLFormater();
        if ((int)($setting['url_format'] ?? 0) === 1 && $class !== null && !self::protectedPath((string)$class)) {
            self::validate($setting, $classes);
            if (in_array($class.'*'.$function, \routing::publicTargets(), true)) {
                $url = (new \url_formater())->get_app_url($setting, $class, $function, $params, $options);
                if ($url !== null) {
                    $base = $default->get_app_url($setting);
                    if (!is_string($url) || !str_starts_with($url, $base) || preg_match('/[\x00-\x20]/', $url)
                        || self::protectedPath(substr(explode('?', $url, 2)[0], strlen($base)))) throw new \RuntimeException('Custom formatter must return a public URL in this app');
                    return $url;
                }
            }
        }
        return $default->get_app_url($setting, $class, $function, $params, $options);
    }
    public static function resolve(array $setting, string $classes, array $configuration, array $server, array $post, string $base): ?array {
        if ((int)($setting['url_format'] ?? 0) === 1) {
            $raw = explode('?', (string)($server['REQUEST_URI'] ?? ''), 2)[0];
            if ($base !== '' && !str_starts_with($raw, $base.'/')) return null;
            $path = substr($raw, strlen($base));
            if (self::protectedPath($path)) return null;
            self::validate($setting, $classes);
            $result = (new \rewrite())->resolve($server, $post, $base);
            if ($result !== null) {
                if (($result['status'] ?? 0) === 200 && !in_array(($result['class'] ?? '').'*'.($result['function'] ?? ''), \routing::publicTargets(), true)) throw new \RuntimeException('Custom route is not a registered public target');
                return $result;
            }
        }
        return (new DefaultRewrite($configuration))->resolve($server, $post, $base);
    }
    public static function htaccess(array $setting, string $classes): string {
        $template = (new DefaultRewrite())->getHtaccess();
        $custom = '';
        if ((int)($setting['url_format'] ?? 0) === 1) {
            self::validate($setting, $classes);
            $rules = trim((new \rewrite())->getHtaccess());
            $count = 0;
            foreach (preg_split('/\r?\n/', $rules) as $line) {
                $line = trim($line);
                if ($line === '' || str_starts_with($line, '#')) continue;
                if (!preg_match('/^Rewrite(?:Rule|Cond)\s/', $line)) throw new \RuntimeException('Custom htaccess supports RewriteRule and RewriteCond only');
                if (str_starts_with($line, 'RewriteRule ')) $count++;
            }
            if ($count > 0) {
                // Skip every custom rule for framework/internal paths. Default rules still execute.
                $custom = "RewriteRule ^(?:fbp|fw4|classes|app|images|api|mcp|oauth|\\.well-known)(?:/|$)|\\* - [S=".$count.",NC]\n".$rules."\n";
            }

        }
        return str_replace("# http://domain.com/\n", $custom."# http://domain.com/\n", $template);
    }
}
