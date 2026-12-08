<?php
/** Code/definition-file placement only. Never mutates an FBP database. */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
try {
    if (count($argv)!==2 || !($root=realpath($argv[1])) || !is_dir($root.'/classes/app')) {
        throw new RuntimeException('Usage: php install_public_blog.php <existing-app-source-root>');
    }
    $source=dirname(__DIR__).'/assets/public-blog';
    $manifest=json_decode(file_get_contents($source.'/public-blog.json'),true,512,JSON_THROW_ON_ERROR);
    $files=$manifest['files'];
    $merge=is_file($root.'/classes/app/public_pages/public_pages.php');
    if ($merge) unset($files['public_pages/public_pages.php']);
    // Preflight every path before creating anything; existing files are never overwritten.
    foreach($files as $from=>$to) {
        foreach([$from,$to] as $path) if(!preg_match('~^[a-zA-Z0-9_/.-]+$~D',$path)||str_contains($path,'..')||$path[0]==='/') throw new RuntimeException('Invalid manifest path');
        if(!is_file($source.'/'.$from)) throw new RuntimeException('Missing asset: '.$from);
        if(file_exists($root.'/'.$to)||is_link($root.'/'.$to)) throw new RuntimeException('Refusing to overwrite: '.$to);
        $parent=dirname($root.'/'.$to);
        while($parent!==$root) {
            if(is_link($parent)||(file_exists($parent)&&!is_dir($parent))) throw new RuntimeException('Unsafe destination parent: '.$to);
            $parent=dirname($parent);
        }
    }
    foreach($files as $from=>$to) {
        $dest=$root.'/'.$to;
        if(!is_dir(dirname($dest))&&!mkdir(dirname($dest),0775,true)) throw new RuntimeException('Cannot create directory');
        if(!copy($source.'/'.$from,$dest)) throw new RuntimeException('Copy failed: '.$to);
    }
    echo 'Installed public-blog: '.count($files)." files. No DB, MCP registry, settings or posts changed.\n";
    if($merge) echo "Existing public_pages preserved: require_once __DIR__.'/blog_pages.php'; and use public_blog_pages; must be merged manually. Preserve existing authentication and allow public access only for blog/blog_image.\n";
    echo "Next: configure definitions/public-blog.json and config/blog-mcp.json in the test app; read the public-blog Skill reference.\n";
} catch(Throwable $e) { fwrite(STDERR,$e->getMessage()."\n"); exit(1); }
