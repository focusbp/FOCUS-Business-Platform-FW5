<?php
require_once __DIR__ . "/PasskeyMailEnrollment.php";
require_once __DIR__ . "/PasskeyEnrollment.php";
/** Shared protocol operations; identity, authorization and persistence stay with each service. */
trait PasskeyServiceOperations {
    use PasskeyMailEnrollment;
    use PasskeyEnrollment;
    public static function encode(string $bytes): string { return rtrim(strtr(base64_encode($bytes),'+/','-_'),'='); }
    public static function decode($s, int $max=16384): string {
        if (!is_string($s) || $s==='' || strlen($s)>ceil($max*4/3) || !preg_match('/^[A-Za-z0-9_-]+$/D',$s)) throw new RuntimeException('認証を確認できませんでした。');
        $raw=base64_decode(strtr($s,'-_','+/'),true);
        if ($raw===false || strlen($raw)>$max || self::encode($raw)!==$s) throw new RuntimeException('認証を確認できませんでした。');
        return $raw;
    }
    public function csrf(): string {
        $token=$this->ctl->get_session('passkey_csrf');
        if (!is_string($token) || strlen($token)!==43) {
            $token=self::encode(random_bytes(32)); $this->ctl->set_session('passkey_csrf',$token);
        }
        return $token;
    }
    public function checkPost(): void {
        if (($_SERVER['REQUEST_METHOD']??'')!=='POST' || ($_SERVER['HTTP_ORIGIN']??'')!==$this->config['origin'] ||
            !is_string($this->ctl->POST('csrf')) || !hash_equals($this->csrf(),$this->ctl->POST('csrf'))) throw new RuntimeException('画面を開き直してお試しください。');
        if ((int)($_SERVER['CONTENT_LENGTH']??0)>65536) throw new RuntimeException('データが大きすぎます。');
    }
    public function throttle(string $kind): void {
        $ip=(string)($_SERVER['REMOTE_ADDR']??'');
        $this->repo->rate('ip:'.$kind.':'.$ip,60,300);
        $this->repo->rate('session:'.$kind.':'.session_id(),30,300);
    }
    private function webauthn(): \lbuchs\WebAuthn\WebAuthn { return new \lbuchs\WebAuthn\WebAuthn($this->config['app_code'], $this->config['rp_id'], ['none'], true); }
    private function pending(string $purpose, string $challenge, ?array $u=null): void {
        $i=$u ? $this->repo->identity((int)$u['id']) : null;
        $this->ctl->set_session('passkey_pending',['purpose'=>$purpose,'challenge'=>self::encode($challenge),'expires'=>time()+180,'rp'=>$this->config['rp_id'],'origin'=>$this->config['origin'],'user_id'=>$u?(int)$u['id']:0,'handle'=>$i['user_handle']??'','epoch'=>$i['epoch']??'']);
    }
    private function consume(string $purpose): array {
        $p=$this->ctl->get_session('passkey_pending');
        $this->ctl->set_session('passkey_pending',null);
        if (!is_array($p) || ($p['purpose']??'')!==$purpose || ($p['expires']??0)<time() || ($p['rp']??'')!==$this->config['rp_id'] || ($p['origin']??'')!==$this->config['origin']) throw new RuntimeException('認証を確認できませんでした。もう一度お試しください。');
        return $p;
    }
    public function keyLabel(array $user): string {
        return $this->config['app_code'].' <'.(string)$user['login_id'].'>';
    }
    public function loginOptions(): object {
        $w=$this->webauthn(); $a=$w->getGetArgs([],120,true,true,true,true,true,true);
        $this->pending('login',$w->getChallenge()->getBinaryString());
        return $a->publicKey;
    }
    public function authenticate($credential, string $purpose = 'login'): array {
        if (!in_array($purpose, ['login','confirm'], true)) throw new RuntimeException('操作を確認してください。');
        $p=$this->consume($purpose); [$raw,$r,$client]=$this->response($credential,'webauthn.get');
        $key=$this->repo->credential($this->config['rp_id'],$raw);
        $u=$this->allowedUser((int)$key['parent_id']); $i=$this->repo->identity((int)$u['id']);
        if ($purpose === 'confirm') {
            $current = $this->currentUser();
            if ((int)$current['id'] !== (int)$u['id'] || (int)$p['user_id'] !== (int)$u['id'] || !hash_equals($i['epoch'], $p['epoch']) || !hash_equals($i['user_handle'], $p['handle'])) throw new RuntimeException('本人のパスキーで認証してください。');
        }
        $handle=self::encode(self::decode($r['userHandle']??null,64));
        if (!hash_equals($i['user_handle'],$handle) || !hash_equals($key['user_handle'],$handle)) throw new RuntimeException('認証を確認できませんでした。');
        $auth=self::decode($r['authenticatorData']??null,4096);
        $w=$this->webauthn();
        $w->processGet($client,$auth,self::decode($r['signature']??null,1024),$key['public_key'],self::decode($p['challenge'],32),(int)$key['sign_count'],true,true);
        $ad=new \lbuchs\WebAuthn\Attestation\AuthenticatorData($auth);
        if ((int)$ad->getIsBackupEligible()!==(int)$key['backup_eligible'] || ($ad->getIsBackup() && !$ad->getIsBackupEligible())) throw new RuntimeException('認証を確認できませんでした。');
        $key['sign_count']=$ad->getSignCount(); $key['backup_state']=(int)$ad->getIsBackup(); $key['last_used_at']=date('Y-m-d H:i:s');
        $this->repo->keys->update($key);
        $this->verifiedKeyId = (int)$key['id'];
        $this->ctl->set_session('passkey_confirm',null);
        return $u;
    }
    public function confirmationOptions(): object {
        $u=$this->currentUser();
        $w=$this->webauthn();
        $options=$w->getGetArgs([],120,true,true,true,true,true,true);
        $this->pending('confirm',$w->getChallenge()->getBinaryString(),$u);
        return $options->publicKey;
    }
    public function confirmPasskey($credential): void {
        $u=$this->authenticate($credential,'confirm');
        $this->rememberVerifiedPasskey($u);
    }
    public function passwordChoicePending(): bool {
        try {
            $u=$this->confirmed(); $proof=$this->ctl->get_session('passkey_confirm');
            $choice=$this->ctl->get_session('passkey_password_choice');
            return !$this->repo->passwordLoginDisabled((int)$u['id']) && ($proof['kind']??'')==='passkey' && is_array($choice) && is_string($choice['next']??null) && ($choice['expires']??0)>=time();
        } catch (RuntimeException $e) { return false; }
    }
    /** Compatibility for already-open choice screens: only continuing is permitted. */
    public function choosePasswordLogin(string $choice): string {
        if ($choice!=='continue' || !$this->passwordChoicePending()) throw new RuntimeException('通常のログインからお試しください。');
        $next=$this->ctl->get_session('passkey_password_choice')['next'];
        $this->ctl->set_session('passkey_password_choice',null);
        return (string)$next;
    }
    public static function renewSession(): void {
        if (session_status() !== PHP_SESSION_ACTIVE) return;
        if (!session_regenerate_id(true)) throw new RuntimeException('セッションを更新できませんでした。');
        $params=session_get_cookie_params();
        setcookie(session_name(),session_id(),['expires'=>0,'path'=>$params['path']?:'/','domain'=>$params['domain'],'secure'=>true,'httponly'=>true,'samesite'=>'Lax']);
    }
}
