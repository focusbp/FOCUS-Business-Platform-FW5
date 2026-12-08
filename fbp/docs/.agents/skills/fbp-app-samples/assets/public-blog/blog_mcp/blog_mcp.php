<?php
/** All blog management functions require an active FBP administrator. */
abstract class blog_mcp implements McpFunctionInterface {
    abstract protected function action(): string;
    public function getInputSchema(Controller $ctl, array $function): array {
        $action = $this->action(); $p = []; $required = [];
        if (in_array($action, ['get','update','delete'], true)) {
            $p['id'] = McpInputValidator::integerSchema('ブログID。',['minimum'=>1]); $required[]='id';
        }
        if ($action === 'list') {
            $p['search'] = McpInputValidator::stringSchema('タイトル・本文の部分一致検索。',['maxLength'=>1000]);
            $p['limit'] = McpInputValidator::integerSchema('取得件数。既定20。',['minimum'=>1,'maximum'=>100]);
            $p['offset'] = McpInputValidator::integerSchema('省略件数。',['minimum'=>0]);
            $p['status'] = McpInputValidator::integerSchema('公開状態で絞り込み。',['minimum'=>0,'maximum'=>1]);
        }
        if (in_array($action, ['create','update'], true)) {
            $p['posted_at'] = McpInputValidator::stringSchema('投稿日時。日本時間 YYYY-MM-DD HH:MM:SS。',['minLength'=>19,'maxLength'=>19]);
            $p['title'] = McpInputValidator::stringSchema('タイトル（300文字以内）。',['minLength'=>1,'maxLength'=>300]);
            $p['body'] = McpInputValidator::stringSchema('プレーンテキスト本文（20000文字以内）。',['minLength'=>1,'maxLength'=>20000]);
            $p['status'] = McpInputValidator::integerSchema('0:下書き、1:公開。既定0。',['minimum'=>0,'maximum'=>1]);
            $p['image_base64'] = McpInputValidator::stringSchema('画像のBase64。JPEG/PNG/GIF/WebP、最大5MiB。更新時は画像を差し替える。',['minLength'=>1,'maxLength'=>6990508]);
            if ($action === 'update') $p['remove_image'] = ['type'=>'boolean','description'=>'trueで画像を削除。image_base64とは併用不可。'];
            if ($action === 'create') $required=['posted_at','title','body'];
        }
        if (in_array($action,['create','update','delete'],true)) { $p['confirm']=['type'=>'boolean','description'=>'公開内容の登録・変更・削除を確認した場合true。']; $required[]='confirm'; }
        return ['type'=>'object','properties'=>$p,'required'=>$required,'additionalProperties'=>false];
    }
    public function getOutputSchema(Controller $ctl, array $function): array { return ['type'=>'object','additionalProperties'=>true]; }
    public function execute(Controller $ctl, McpFunctionRequest $request): McpActionResult {
        if ($ctl->get_dsp_channel() !== 'mcp' || $request->subjectType() !== 'fbp_user' || $request->subjectId() <= 0) throw new DomainException('MCP管理者認証が必要です。');
        // Open every DB before reading; adding a DB may cause FFM to reacquire locks.
        $users=$ctl->db('user','user'); $files=$ctl->db('file','upload'); $db=$ctl->db('site_blog');
        $user=$users->get($request->subjectId());
        if (!$user || (int)($user['status'] ?? -1)!==0 || (int)($user['type'] ?? -1)!==0) throw new DomainException('FBP管理者のみ利用できます。');
        $schema=$this->getInputSchema($ctl,[]);
        foreach ($request->arguments() as $key=>$value) {
            $rule=$schema['properties'][$key] ?? null;
            if (!$rule || !match($rule['type']) { 'integer'=>is_int($value), 'boolean'=>is_bool($value), default=>is_string($value) }) throw new DomainException('入力項目または型が不正です: '.$key);
        }
        $action=$this->action();
        if (in_array($action,['create','update','delete'],true) && $request->get('confirm')!==true) throw new DomainException('変更にはconfirm=trueが必要です。');
        if ($action==='list') {
            $rows=array_values($db->getall('posted_at', SORT_DESC));
            $search=mb_strtolower(McpInputValidator::string($request,'search',['default'=>'','maxLength'=>1000]));
            if ($search!=='') $rows=array_values(array_filter($rows,fn($r)=>mb_strpos(mb_strtolower($r['title']."\n".$r['body']),$search)!==false));
            if ($request->has('status')) {
                $flag=McpInputValidator::integer($request,'status',['minimum'=>0,'maximum'=>1]);
                $rows=array_values(array_filter($rows,fn($r)=>(int)$r['status']===$flag));
            }
            $limit=McpInputValidator::integer($request,'limit',['default'=>20,'minimum'=>1,'maximum'=>100]);
            $offset=McpInputValidator::integer($request,'offset',['default'=>0,'minimum'=>0]);
            return McpFunctionResult::success('ブログを取得しました。',['items'=>array_map(fn($r)=>self::output($ctl,$r),array_slice($rows,$offset,$limit)),'total'=>count($rows),'offset'=>$offset,'limit'=>$limit]);
        }
        $row=[];
        if ($action!=='create') {
            $id=McpInputValidator::integer($request,'id',['required'=>true,'minimum'=>1]);
            $row=$db->get($id);
            if (!$row) throw new DomainException('ブログが見つかりません。');
            if ($action==='get') return McpFunctionResult::success('ブログを取得しました。',['item'=>self::output($ctl,$row)]);
            if ($action==='delete') {
                if ($request->get('confirm')!==true) throw new DomainException('削除にはconfirm=trueが必要です。');
                $db->delete($id);
                if (!empty($row['image'])) $ctl->delete_file($row['image']);
                return McpFunctionResult::success('ブログを削除しました。',['id'=>$id,'deleted'=>true]);
            }
        }
        $changes=[];
        foreach (['title'=>300,'body'=>20000] as $key=>$max) {
            if ($action==='create' || $request->has($key)) {
                $changes[$key]=McpInputValidator::string($request,$key,['required'=>true,'maxLength'=>$max]);
                if (strlen($changes[$key])>($key==='title'?900:60000)) throw new DomainException('保存できる本文・タイトルの長さを超えています。');
                if ($key==='title' && preg_match('/[\r\n\x00]/',$changes[$key])) throw new DomainException('タイトルは1行で指定してください。');
            }
        }
        if ($action==='create' || $request->has('posted_at')) {
            $date=McpInputValidator::string($request,'posted_at',['required'=>true]);
            $dt=DateTimeImmutable::createFromFormat('!Y-m-d H:i:s',$date,new DateTimeZone('Asia/Tokyo'));
            if (!$dt || $dt->format('Y-m-d H:i:s')!==$date) throw new DomainException('投稿日時はYYYY-MM-DD HH:MM:SS形式で指定してください。');
            $changes['posted_at']=$dt->getTimestamp();
        }
        if ($action==='create' || $request->has('status')) $changes['status']=McpInputValidator::integer($request,'status',['default'=>0,'minimum'=>0,'maximum'=>1]);
        $remove=$request->get('remove_image',false);
        if ($remove && $request->has('image_base64')) throw new DomainException('画像登録と画像削除は同時に指定できません。');
        $bytes=null; $mime='';
        if ($request->has('image_base64')) {
            $encoded=McpInputValidator::string($request,'image_base64',['required'=>true,'maxLength'=>6990508]);
            $bytes=base64_decode($encoded,true);
            $info=$bytes===false ? false : @getimagesizefromstring($bytes);
            $mime=(string)($info['mime'] ?? '');
            if (!$info || strlen($bytes)>5*1024*1024 || !in_array($mime,['image/jpeg','image/png','image/gif','image/webp'],true) || $info[0]*$info[1]>25000000) throw new DomainException('5MiB・2500万画素以内のJPEG/PNG/GIF/WebP画像を指定してください。');
        }
        if (!$changes && !$remove && $bytes===null) throw new DomainException('変更する項目を指定してください。');
        $decoded = $bytes===null ? null : @imagecreatefromstring($bytes);
        if ($bytes!==null && $decoded===false) throw new DomainException('画像データを読み込めません。');
        $newFile=0; $oldFile=(int)($row['image'] ?? 0);
        if ($bytes!==null) {
            $ext=['image/jpeg'=>'jpg','image/png'=>'png','image/gif'=>'gif','image/webp'=>'webp'][$mime];
            $file=['filename'=>'blog.'.$ext]; $files->insert($file); $newFile=(int)$file['id'];
            try {
                $file['path']='upload_file_'.$newFile; $file['path_th']=$file['path'].'_th';
                $ctl->save_file($file['path'],$bytes);
                $width=min(120,imagesx($decoded)); $height=max(1,(int)round(imagesy($decoded)*$width/imagesx($decoded)));
                $thumb=imagecreatetruecolor($width,$height); imagealphablending($thumb,false); imagesavealpha($thumb,true);
                imagecopyresampled($thumb,$decoded,0,0,0,0,$width,$height,imagesx($decoded),imagesy($decoded));
                ob_start(); imagepng($thumb); $thumbnail=ob_get_clean();
                imagedestroy($thumb); imagedestroy($decoded);
                $ctl->save_file($file['path_th'],$thumbnail);
                $files->update($file); $changes['image']=$newFile;
            } catch (Throwable $e) { $ctl->delete_file($newFile); throw $e; }
        } elseif ($remove) $changes['image']=0;
        try {
            if ($action==='create') $id=$db->insert($changes);
            else { $changes['id']=$id; $db->update($changes); }
            if ($newFile) {
                $file['table_identifer']=$db->get_identifier(); $file['row_id']=$id; $files->update($file);
            }
        } catch (Throwable $e) { if ($newFile) $ctl->delete_file($newFile); throw $e; }
        if (($newFile || $remove) && $oldFile) $ctl->delete_file($oldFile);
        return McpFunctionResult::success('ブログを保存しました。',['item'=>self::output($ctl,$db->get($id))]);
    }
    private static function output(Controller $ctl, array $row): array {
        $public=(int)$row['status']===1 && (int)$row['posted_at']>0 && (int)$row['posted_at']<=time();
        $params=['id'=>$ctl->encrypt((string)$row['id'])];
        return ['id'=>(int)$row['id'],'posted_at'=>(new DateTimeImmutable('@'.(int)$row['posted_at']))->setTimezone(new DateTimeZone('Asia/Tokyo'))->format('Y-m-d H:i:s'),
            'title'=>(string)$row['title'],'body'=>(string)$row['body'],'status'=>(int)$row['status'],
            'has_image'=>!empty($row['image']),
            'detail_url'=>$public ? $ctl->get_APP_URL('public_pages','blog',$params) : '',
            'image_url'=>$public && !empty($row['image']) ? $ctl->get_APP_URL('public_pages','blog_image',$params) : ''];
    }

}
