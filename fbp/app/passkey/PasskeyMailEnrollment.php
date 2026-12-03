<?php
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
        $i=$this->repo->identity((int)$u['id']);
        $token=self::encode(random_bytes(32));
        // Use the validated current origin; a posted host can never select the recipient site.
        $url=preg_replace('/^http:/','https:',$this->ctl->get_APP_URL('passkey','mail_register'));
        $parts=parse_url($url);
        if (!is_array($parts) || ($parts['scheme']??'')!=='https'
            || 'https://'.($parts['host']??'').(isset($parts['port'])?':'.$parts['port']:'')!==$this->config['origin']) {
            throw new RuntimeException('登録先のURL設定を確認してください。');
        }
        foreach ($this->repo->mailEnrollments->getall() as $old) {
            if ((int)$old['expires']<=time()) $this->repo->mailEnrollments->delete($old['id']);
            elseif ((int)$old['user_id']===(int)$u['id']) {
                $old['status']=1;$this->repo->mailEnrollments->update($old);
            }
        }
        $ticket=[
            'user_id'=>$u['id'],'token_hash'=>hash('sha256',$token),'epoch'=>$i['epoch'],
            'user_handle'=>$i['user_handle'],'rp_id'=>$this->config['rp_id'],'origin'=>$this->config['origin'],
            'email_hash'=>hash('sha256',strtolower($u['email'])),'expires'=>time()+259200,'status'=>0,
        ];
        $this->repo->mailEnrollments->insert($ticket);
        $url.='#'.$token;
        $body="パスキー登録用のURLをお送りします。\n\n".$url
            ."\n\n有効期間は3日間です。最新の登録URLだけが有効です。\n"
            ."URLを開いてから30分以内に登録してください。\n登録後はパスキーでログインしてください。\n"
            ."登録済みのパスキーは引き続き利用できます。\nお心当たりがない場合は、このメールを破棄してください。\n";
        // Persist the new ticket before SMTP and release all locks; an uncertain send is not retried.
        $this->ctl->close_all_db();
        try {
            $this->ctl->send_mail_string(null,$u['email'],'パスキー登録URLのご案内',$body,null,true,['sensitive'=>true]);
        } catch (Throwable $e) {
            throw new RuntimeException('メールの送信完了を確認できませんでした。受信メールをご確認ください。届かない場合は、しばらく待って再発行してください。');
        }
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
        $u=$this->repo->user((int)$row['user_id']);$this->repo->assertMailEnrollmentUser($u);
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
