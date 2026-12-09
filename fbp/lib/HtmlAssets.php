<?php
/** Release-owned asset declarations. Executable files are deployed as reviewed source, never fetched by URL. */
final class HtmlAssets {
    public static function options(): array {
        return ['kind'=>['js'=>'JavaScript','css'=>'CSS'], 'source'=>['app'=>'アプリ内','external'=>'外部配信（例外）'], 'enabled'=>['0'=>'無効','1'=>'有効'], 'loading'=>['defer'=>'defer（推奨）','blocking'=>'通常','module'=>'module']];
    }
    public static function normalize(array $input): array {
        $row=[];
        foreach(['asset_key','title','kind','source','path','version','license','group_name','loading','reason'] as $k) {
            if(isset($input[$k]) && !is_scalar($input[$k])) throw new DomainException('入力形式を確認してください。');
            $row[$k]=trim((string)($input[$k]??''));
        }
        foreach(['id','sort','enabled'] as $k){
            $v=$input[$k]??'0';
            if(!is_scalar($v)||!preg_match('/^[0-9]{1,8}$/D',(string)$v)) throw new DomainException('ID・読込順・状態は整数で指定してください。');
            $row[$k]=(int)$v;
        }
        return $row;
    }
    public static function validate(array $row, string $root, bool $upload = false): void {
        foreach(self::options() as $k=>$values) if(!array_key_exists((string)$row[$k],$values)) throw new DomainException('選択項目を確認してください。');
        foreach(['asset_key'=>80,'title'=>255,'path'=>1024,'version'=>80,'license'=>255,'group_name'=>80,'reason'=>1024] as $k=>$max) {
            if(strlen($row[$k])>$max || preg_match('/[\x00-\x1f\x7f]/',$row[$k])) throw new DomainException('文字数または制御文字を確認してください。');
        }
        if(!preg_match('/^[a-z][a-z0-9_-]*$/D',$row['asset_key'])||$row['title']==='') throw new DomainException('識別名（半角英数字）と表示名を入力してください。');
        if($row['group_name']!==''&&!preg_match('/^[a-z][a-z0-9_-]*$/D',$row['group_name'])) throw new DomainException('グループ名は半角英数字・_・-で指定してください。');
        if($row['source']==='external') {
            $url=parse_url($row['path']);
            if(!$url||($url['scheme']??'')!=='https'||empty($url['host'])||!preg_match('/^[a-z0-9.-]+$/iD',$url['host'])||isset($url['user'])||isset($url['pass'])||isset($url['fragment'])||(($url['port']??443)!==443)||str_contains($row['path'],'\\')||preg_match('/\s/',$row['path'])) throw new DomainException('外部配信には認証情報を含まないHTTPS URLを指定してください。');
            if($row['reason']==='') throw new DomainException('外部配信の用途・例外理由を入力してください。');
        } else {
            if(!$upload) self::localFile($row,$root);
        }
    }
    public static function localFile(array $row, string $root): string {
        $path=$row['path'];
        if(!preg_match('#^[A-Za-z0-9_-]+(?:[./][A-Za-z0-9_-]+)*$#D',$path) || str_contains($path,'..')) throw new DomainException('相対パスを指定してください（上位階層への移動は禁止）。');
        $ext=strtolower(pathinfo($path,PATHINFO_EXTENSION));
        if(!in_array($ext,$row['kind']==='css'?['css']:['js','mjs'],true)) throw new DomainException('種別に一致するJS/CSSファイルを指定してください。');
        $base=$root.'/classes/app/images';
        $realBase=realpath($base);$file=realpath($base.'/'.$path);
        if(!$realBase||!$file||!str_starts_with($file,$realBase.'/')||!is_file($file)||!is_readable($file)) throw new DomainException('配置済みファイルが見つかりません。');
        return $file;
    }
    public static function tags(Controller $ctl,string $key='',string $group='',string $kind=''): string {
        if($key===''&&$group==='')return '';
        if($kind!==''&&!in_array($kind,['js','css'],true))return '';
        $rows=$ctl->db('html_assets','html_assets')->getall('sort',SORT_ASC);
        usort($rows,fn($a,$b)=>[(int)$a['sort'],(int)$a['id']]<=>[(int)$b['sort'],(int)$b['id']]);
        $root=dirname(__DIR__,2);$base=rtrim($ctl->get_APP_URL(),'/');$seen=[];$html='';
        foreach($rows as $row){
            if((int)$row['enabled']!==1 || ($key!=='' ? $row['asset_key']!==$key : $row['group_name']!==$group) || ($kind!==''&&$row['kind']!==$kind)) continue;
            try{self::validate($row,$root);}catch(DomainException $e){continue;}
            if($row['source']==='external') $url=$row['path'];
            else {$file=self::localFile($row,$root);$url=$base.'/images/'.$row['path'].'?v='.substr(hash_file('sha256',$file),0,16);}
            if(isset($seen[$url]))continue;$seen[$url]=true;
            $url=htmlspecialchars($url,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
            $assetKey=htmlspecialchars($row['asset_key'],ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
            if($row['kind']==='css')$html.='<link data-html-asset="'.$assetKey.'" rel="stylesheet" href="'.$url.'">'."\n";
            else {$mode=['blocking'=>'','defer'=>' defer','module'=>' type="module"'][$row['loading']];$html.='<script data-html-asset="'.$assetKey.'" src="'.$url.'"'.$mode.'></script>'."\n";}
        }
        return $html;
    }
}
