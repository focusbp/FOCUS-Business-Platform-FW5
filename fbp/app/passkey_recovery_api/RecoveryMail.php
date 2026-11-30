<?php
/** Fixed recovery operation. No raw token or address is returned to the task worker. */
final class RecoveryMail {
    public static function send(Controller $ctl,array $payload): array {
        $subject=$ctl->get_dsp_system_subject();
        if ($ctl->get_dsp_channel()!=='api'||$ctl->get_classname()!=='passkey_recovery_api'
            ||$ctl->get_called_function()!=='send'||($subject['verified']??false)!==true||($subject['kind']??'')!=='api') throw new RuntimeException('Authenticated recovery API required.');
        $key=$payload['request_key']??'';$email=$payload['email']??'';
        if (!is_string($key)||!preg_match('/^[a-f0-9]{64}$/D',$key)||!is_string($email)||strlen($email)>255||!filter_var($email,FILTER_VALIDATE_EMAIL)) throw new RuntimeException('Invalid recovery request.');
        $mail=$payload['mail']??null;
        if(!is_array($mail)||count($mail)!==2||!is_string($mail['subject']??null)||trim($mail['subject'])===''||strlen($mail['subject'])>200
            ||strpbrk($mail['subject'],"\r\n")!==false||!is_string($mail['body']??null)||strlen($mail['body'])>8000
            ||substr_count($mail['body'],'{{passkey_recovery_url}}')!==1)throw new RuntimeException('Invalid recovery mail template.');
        $service=new PasskeyService($ctl);
        $receipt=$ctl->db('receipt','passkey_recovery_api');
        $siteHost=$payload['site_host']??'';
        if(!is_string($siteHost))throw new RuntimeException('Invalid registration host.');
        if($siteHost!=='') {
            $all=require $ctl->dirs->appdir_user.'/passkey/config.php';
            $mode=in_array($_SERVER['HTTP_HOST']??'',$all['test']['hosts']??[],true)?'test':'production';
            if(!in_array($siteHost,$all[$mode]['hosts']??[],true))throw new RuntimeException('Unknown registration host.');
        }
        $hash=hash('sha256',strtolower($email).':'.$siteHost);
        $rows=$receipt->select('request_key',$key,true);
        if ($rows) {
            $prior=array_values($rows)[0];
            if (!hash_equals($prior['payload_hash'],$hash)) throw new RuntimeException('Request conflict.');
            return ['state'=>$prior['state'],'duplicate'=>true];
        }
        $matches=array_values(array_filter($service->repo->users->getall(),static fn($u)=>
            (int)($u['status']??1)===0&&in_array((int)($u['type']??-1),[0,1],true)
            &&filter_var($u['email']??'',FILTER_VALIDATE_EMAIL)&&strcasecmp($u['email'],$email)===0));
        $row=['request_key'=>$key,'payload_hash'=>$hash,'state'=>'no_match','created_at'=>time()];
        if (count($matches)!==1) {$row['state']=$matches?'manual':'no_match';$receipt->insert($row);return ['state'=>$row['state']];}
        $user=$service->repo->user((int)$matches[0]['id']);
        if ($service->repo->passwordLoginDisabled((int)$user['id'])) {$row['state']='manual';$receipt->insert($row);return ['state'=>'manual'];}
        $service->repo->rate('recovery-mail:'.hash('sha256',strtolower($user['email'])),3,3600);
        $token=bin2hex(random_bytes(24));
        $user['password_reset_token_hash']=hash('sha256',$token);
        $user['password_reset_token_expires_at']=time()+259200;
        $user['password_reset_token_sent_at']=time();
        $service->repo->users->update($user);
        $row['state']='sending';$receipt->insert($row);
        $url=preg_replace('/^http:/','https:',$ctl->get_APP_URL('password_reset','passkey_token_page',['token'=>$token]));
        if($siteHost!=='') {
            $parts=parse_url($url);
            $url='https://'.$siteHost.($parts['path']??'/').(isset($parts['query'])?'?'.$parts['query']:'');
        }
        // Persist the sending marker before SMTP. An uncertain send is never repeated automatically.
        $ctl->close_all_db();
        $state='sent';
        try {
            // The signed caller supplies the fixed plain-text template. Never create email_format in production.
            $body=str_replace('{{passkey_recovery_url}}',$url,$mail['body']);
            $ctl->send_mail_string(null,$user['email'],$mail['subject'],$body,null,true,['sensitive'=>true]);
        } catch(Throwable $e) {$state='uncertain';}
        unset($url,$token,$body);
        $receipt=$ctl->db('receipt','passkey_recovery_api');
        $row['state']=$state;$receipt->update($row);
        return ['state'=>$state];
    }
}
