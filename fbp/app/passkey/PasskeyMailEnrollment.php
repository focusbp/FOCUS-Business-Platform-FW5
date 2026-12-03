<?php
require_once __DIR__.'/PasskeyMail.php';
/** Mailbox proof permits one additional credential, never a login or a key reset. */
trait PasskeyMailEnrollment {
    public function requestMailEnrollment(string $email): void {
        $email=trim($email);
        $this->repo->rate('mail-enrollment-ip:'.($_SERVER['REMOTE_ADDR']??''),10,900);
        $this->repo->rate('mail-enrollment-session:'.session_id(),5,900);
        if ($email==='' || strlen($email)>255 || !filter_var($email,FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('登録済みのメールアドレスを入力してください。');
        }
        $this->repo->rate('mail-enrollment-address:'.strtolower($email),3,3600);
        $matches=$this->repo->mailEnrollmentCandidates($email);
        if (!$matches) throw new RuntimeException('このメールアドレスは登録されていません。管理者へお問い合わせください。');
        if (count($matches)!==1) throw new RuntimeException('メールアドレスが複数のユーザーに登録されています。管理者へお問い合わせください。');
        $u=$this->repo->user((int)$matches[0]['id']);
        $this->repo->assertMailEnrollmentUser($u);
        $url=$this->issueEnrollment($u);
        $mail=PasskeyMail::render($this->ctl,'enrollment',$url);
        // Persist the new ticket before SMTP and release all locks; an uncertain send is not retried.
        $this->ctl->close_all_db();
        try {
            PasskeyMail::deliver($this->ctl,$u['email'],$mail);
        } catch (Throwable $e) {
            throw new RuntimeException('メールの送信完了を確認できませんでした。受信メールをご確認ください。届かない場合は、しばらく待って再発行してください。');
        }
    }

    /** Call only after the entry's POST/CSRF checks (management routes or passkey API). */
    public function issueAdminEnrollment(int $userId): string {
        $master=$this->currentUser();
        if ((int)$master['type']!==0) throw new RuntimeException('管理者権限が必要です。');
        $this->repo->rate('enrollment-admin:'.$master['id'],10,900);
        return $this->issueEnrollment($this->repo->user($userId),(int)$master['id']);
    }

    /** Shared issuer for validated mailbox/API recipients and authenticated administrators. */
    public function issueEnrollment(array $user,int $issuedBy=0,string $siteHost=''): string {
        $u=$this->repo->user((int)$user['id']);
        if ($issuedBy>0) {
            $master=$this->currentUser();
            if ((int)$master['id']!==$issuedBy || (int)$master['type']!==0) throw new RuntimeException('管理者権限が必要です。');
        } elseif ($issuedBy===0) {
            $this->repo->assertMailEnrollmentUser($u);
            if (!filter_var($u['email']??'',FILTER_VALIDATE_EMAIL)) throw new RuntimeException('登録済みのメールアドレスを入力してください。');
        } else throw new RuntimeException('登録元を確認してください。');
        $i=$this->repo->identity((int)$u['id']);
        $token=self::encode(random_bytes(32));
        // Use the validated current origin; a posted host can never select the recipient site.
        $url=preg_replace('/^http:/','https:',$this->ctl->get_APP_URL('passkey','mail_register'));
        $parts=parse_url($url);
        if (!is_array($parts) || ($parts['scheme']??'')!=='https'
            || 'https://'.($parts['host']??'').(isset($parts['port'])?':'.$parts['port']:'')!==$this->config['origin']) {
            throw new RuntimeException('登録先のURL設定を確認してください。');
        }
        $host=$this->config['rp_id'];
        if ($siteHost!=='') {
            $all=require $this->ctl->dirs->appdir_user.'/passkey/config.php';
            $mode=in_array($host,$all['test']['hosts']??[],true)?'test':'production';
            if (!in_array($siteHost,$all[$mode]['hosts']??[],true) || !preg_match('/^[a-z0-9.-]+$/D',$siteHost)) throw new RuntimeException('登録先のURL設定を確認してください。');
            $host=$siteHost;
            $url='https://'.$host.($parts['path']??'/').(isset($parts['query'])?'?'.$parts['query']:'');
        }
        foreach ($this->repo->mailEnrollments->getall() as $old) {
            if ((int)$old['expires']<=time()) $this->repo->mailEnrollments->delete($old['id']);
            elseif ((int)$old['user_id']===(int)$u['id']) {
                $old['status']=1;$this->repo->mailEnrollments->update($old);
            }
        }
        $ticket=[
            'user_id'=>$u['id'],'token_hash'=>hash('sha256',$token),'epoch'=>$i['epoch'],
            'user_handle'=>$i['user_handle'],'rp_id'=>$host,'origin'=>'https://'.$host,'issued_by'=>$issuedBy,
            'email_hash'=>hash('sha256',strtolower((string)($u['email']??''))),'expires'=>time()+259200,'status'=>0,
        ];
        $this->repo->clearLegacyEnrollment((int)$u['id']);
        $this->repo->mailEnrollments->insert($ticket);
        return $url.'#'.$token;
    }

    public function claimMailEnrollment(string $token): array {
        $this->ctl->set_session('passkey_mail_grant',null);
        $this->ctl->set_session('passkey_pending',null);
        if (!preg_match('/^[A-Za-z0-9_-]{43}$/D',$token)) throw new RuntimeException('登録URLが無効か、有効期限が切れています。最新のURLからお試しください。');
        $rows=$this->repo->mailEnrollments->select('token_hash',hash('sha256',$token),true);
        if (count($rows)!==1) throw new RuntimeException('登録URLが無効か、有効期限が切れています。最新のURLからお試しください。');
        $row=array_values($rows)[0];
        $this->ctl->set_session('passkey_mail_grant',[
            'id'=>(int)$row['id'],'token_hash'=>hash('sha256',$token),'expires'=>min(time()+1800,(int)$row['expires']),
        ]);
        try {$u=$this->mailEnrollmentUser();}
        catch (Throwable $e) {$this->ctl->set_session('passkey_mail_grant',null);throw $e;}
        return $this->mailEnrollmentStatus();
    }

    public function mailEnrollmentStatus(): array {
        $u=$this->mailEnrollmentUser();
        return ['label'=>$this->keyLabel($u),'expires'=>$this->ctl->get_session('passkey_mail_grant')['expires']];
    }

    private function mailEnrollmentUser(): array {
        $error='登録URLが無効か、有効期限が切れています。最新のURLを開くか、再発行してください。';
        $grant=$this->ctl->get_session('passkey_mail_grant');
        $row=is_array($grant)?$this->repo->mailEnrollments->get((int)($grant['id']??0)):null;
        if (!is_array($row) || (int)$row['status']!==0 || (int)$row['expires']<=time()
            || ($grant['expires']??0)<=time() || ($grant['expires']??0)>time()+1800
            || !hash_equals($row['token_hash'],(string)($grant['token_hash']??''))
            || $row['rp_id']!==$this->config['rp_id'] || $row['origin']!==$this->config['origin']) throw new RuntimeException($error);
        $u=$this->repo->user((int)$row['user_id']);
        if ((int)($row['issued_by']??0)>0) {
            $issuer=$this->repo->user((int)$row['issued_by']);
            if ((int)$issuer['type']!==0) throw new RuntimeException($error);
        } else $this->repo->assertMailEnrollmentUser($u);
        $i=$this->repo->identity((int)$u['id']);
        if (!hash_equals($row['epoch'],$i['epoch']) || !hash_equals($row['user_handle'],$i['user_handle'])
            || !hash_equals($row['email_hash'],hash('sha256',strtolower((string)($u['email']??''))))) throw new RuntimeException($error);
        return $u;
    }

    private function consumeMailEnrollment(): void {
        $this->mailEnrollmentUser();
        $grant=$this->ctl->get_session('passkey_mail_grant');
        $row=$this->repo->mailEnrollments->get((int)$grant['id']);
        $row['status']=1;$this->repo->mailEnrollments->update($row);
        $this->ctl->set_session('passkey_mail_grant',null);
    }
}
