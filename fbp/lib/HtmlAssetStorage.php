<?php
/** Development-only, source-first asset upload storage. */
final class HtmlAssetStorage {
    const MAX_BYTES=10485760;
    public static function configure(string $runtimeRoot,string $sourceRoot): array {
        if(PHP_SAPI!=='cli')throw new RuntimeException('CLI only');
        $runtime=realpath($runtimeRoot);$source=realpath($sourceRoot);
        if(!$runtime||!$source||!is_dir($runtime.'/classes/data')||!is_dir($source.'/classes/app'))throw new DomainException('Application roots required');
        $dir=$runtime.'/classes/data/_local';
        if(!is_dir($dir)&&!mkdir($dir,0700,true))throw new RuntimeException('Cannot create local configuration');
        if(file_put_contents($dir.'/html-assets-source.json',json_encode(['runtime_root'=>$runtime,'source_root'=>$source],JSON_THROW_ON_ERROR))===false)throw new RuntimeException('Cannot save configuration');
        chmod($dir.'/html-assets-source.json',0600);
        return ['ok'=>true];
    }
    public static function sourceRoot(string $runtime): string {
        $runtime=realpath($runtime)?:'';
        $file=$runtime.'/classes/data/_local/html-assets-source.json';
        if(!is_file($file))throw new DomainException('アップロード保存先が未設定です。CLIで編集元アプリを設定してください。');
        $config=json_decode(file_get_contents($file),true);
        $source=realpath((string)($config['source_root']??''));
        if(($config['runtime_root']??'')!==$runtime||!$source||!is_dir($source.'/classes/app'))throw new DomainException('アップロード保存先を確認してください。');
        return $source;
    }
    public static function store(array $file,string $key,string $kind,string $runtime): string {
        if(($file['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK||!is_string($file['tmp_name']??null)||!is_string($file['name']??null)||!is_uploaded_file($file['tmp_name']))throw new DomainException('ファイルのアップロードに失敗しました。');
        $ext=strtolower(pathinfo((string)$file['name'],PATHINFO_EXTENSION));
        if(!in_array($ext,$kind==='css'?['css']:['js','mjs'],true))throw new DomainException('種別に合うJS/CSSファイルを選択してください。');
        $size=filesize($file['tmp_name']);
        if(!$size||$size>self::MAX_BYTES)throw new DomainException('ファイルは1バイト以上10MiB以内にしてください。');
        $content=file_get_contents($file['tmp_name']);
        if($content===false||str_contains($content,"\0")||preg_match('/<\?(?:php|=|\s)/i',$content))throw new DomainException('実行用PHPやバイナリを含むファイルは登録できません。');
        if(!preg_match('/^[a-z][a-z0-9_-]{0,79}$/D',$key))throw new DomainException('識別名を確認してください。');
        $source=self::sourceRoot($runtime);$name=$key.'-'.hash('sha256',$content).'.'.$ext;
        foreach(array_unique([$source,realpath($runtime)]) as $root){
            $base=realpath($root.'/classes/app');
            foreach(['images','html-assets'] as $segment){
                $next=$base.'/'.$segment;
                if(is_link($next))throw new DomainException('保存先のシンボリックリンクは使用できません。');
                if(!is_dir($next)&&!mkdir($next,0755))throw new RuntimeException('保存先を作成できません。');
                $base=realpath($next);
            }
            $target=$base.'/'.$name;
            if(is_link($target))throw new DomainException('保存先を確認してください。');
            if(is_file($target)){if(hash_file('sha256',$target)!==hash('sha256',$content))throw new RuntimeException('保存済みファイルが一致しません。');continue;}
            $tmp=tempnam($base,'.html-asset-');
            if($tmp===false)throw new RuntimeException('一時ファイルを作成できません。');
            try{if(file_put_contents($tmp,$content)!==strlen($content)||!chmod($tmp,0644)||!rename($tmp,$target))throw new RuntimeException('ファイルの保存に失敗しました。');}finally{if(is_file($tmp))unlink($tmp);}
        }
        return 'html-assets/'.$name;
    }
}
