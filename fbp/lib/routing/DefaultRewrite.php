<?php
namespace FBP\Routing;
require_once __DIR__.'/Rewrite.php';
require_once __DIR__.'/../../classes/rewrite/RewriteRouter.php';
final class DefaultRewrite implements Rewrite {
    public function __construct(private array $configuration = []) {}
    public function resolve(array $server, array $post, string $basePath): ?array {
        return (new \RewriteRouter($this->configuration))->resolve($server, $post, $basePath);
    }
    public function getHtaccess(): string {
        return file_get_contents(__DIR__.'/../../app/setting/Templates/htaccess.tpl');
    }
}
