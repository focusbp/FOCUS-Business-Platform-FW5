<?php
namespace FBP\Routing;
interface Rewrite {
    public function resolve(array $server, array $post, string $basePath): ?array;
    public function getHtaccess(): string;
}
