<?php
require_once __DIR__.'/PasskeyServiceOperations.php';
require_once __DIR__.'/PasskeyConfig.php';
require_once __DIR__.'/PasskeyRepository.php';
require_once __DIR__.'/vendor/lbuchs/src/WebAuthn.php';
final class PasskeyService {
    use PasskeyServiceOperations;
    public const REGISTRATION_TTL = 1800;
    private $ctl;
    private ?int $verifiedKeyId = null;
    public $repo;
    public $config;
    public function __construct(Controller $ctl) {
        $this->ctl=$ctl;
        $this->config=PasskeyConfig::load($ctl);
        $this->repo=new PasskeyRepository($ctl);
    }
    public function currentUser(): array {
        if (!$this->ctl->get_session('login')) throw new RuntimeException('ログインし直してください。');
        if (in_array($this->ctl->get_session('passkey_authentication_method'), ['onetimecode','managed_master'], true)
            && (int)$this->ctl->get_session('onetimecode_session_expires') <= time()) throw new RuntimeException('ログインし直してください。');
        require_once __DIR__.'/PasskeySession.php';
        if (PasskeySession::expired($this->ctl)) {
            self::clearAuth($this->ctl);
            throw new RuntimeException('ログインし直してください。');
        }
        $u=$this->allowedUser((int)$this->ctl->get_session('user_id'));
        $i=$this->repo->identity((int)$u['id']);
        if (!hash_equals($i['epoch'],(string)$this->ctl->get_session('passkey_epoch'))) throw new RuntimeException('ログインし直してください。');
        return $u;
    }
    private function allowedUser(int $id): array {
        return $this->repo->user($id);
    }
    public function confirm($password): array {
        $u=$this->currentUser();
        if (in_array($this->ctl->get_session('passkey_authentication_method'), ['onetimecode','managed_master'], true) || $this->repo->passwordLoginDisabled((int)$u['id'])) throw new RuntimeException('パスキーで本人確認してください。');
        $this->repo->rate('confirm:'.$u['id'],5,900);
        if (!is_string($password) || $password==='' || strlen($password)>4096) throw new RuntimeException('パスワードを確認してください。');
        $stored=(string)$u['password'];
        $info=password_get_info($stored);
        $ok=($info['algo']??null) ? password_verify($password,$stored) : hash_equals($stored,$password);
        if (!$ok) throw new RuntimeException('パスワードを確認してください。');
        $this->repo->clearRate('confirm:'.$u['id']);
        $i=$this->repo->identity((int)$u['id']);
        $this->ctl->set_session('passkey_confirm',['user_id'=>(int)$u['id'],'epoch'=>$i['epoch'],'expires'=>time()+300,'registration_expires'=>time()+self::REGISTRATION_TTL,'kind'=>'password']);
        return $u;
    }
    /** A password checked at login authorizes only one short-lived registration. */
    public function rememberRegistrationLogin($password): void {
        $this->ctl->set_session('passkey_registration', null);
        if ($this->ctl->get_session('passkey_authentication_method') !== 'password' || !is_string($password) || $password === '') return;
        $u=$this->currentUser();
        if ($this->repo->passwordLoginDisabled((int)$u['id'])) return;
        $stored=(string)$u['password'];
        $info=password_get_info($stored);
        if (!(($info['algo']??null) ? password_verify($password,$stored) : hash_equals($stored,$password))) return;
        $i=$this->repo->identity((int)$u['id']);
        $this->ctl->set_session('passkey_registration', ['user_id'=>(int)$u['id'], 'epoch'=>$i['epoch'],
            'rp'=>$this->config['rp_id'], 'origin'=>$this->config['origin'], 'expires'=>time()+self::REGISTRATION_TTL]);
    }
    public function registrationExpires(): int {
        $u=$this->currentUser();
        $i=$this->repo->identity((int)$u['id']);
        $grant=$this->ctl->get_session('passkey_registration');
        if ($this->ctl->get_session('passkey_authentication_method') === 'password'
            && !$this->repo->passwordLoginDisabled((int)$u['id']) && is_array($grant)
            && ($grant['user_id']??null)===(int)$u['id'] && ($grant['expires']??0)>time()
            && ($grant['expires']??0)<=time()+self::REGISTRATION_TTL && ($grant['rp']??'')===$this->config['rp_id']
            && ($grant['origin']??'')===$this->config['origin']
            && hash_equals($i['epoch'], (string)($grant['epoch']??''))) return (int)$grant['expires'];
        return 0;
    }
    /** An authenticated ordinary session may enroll its first key on this RP. */
    public function sessionRegistrationAllowed(): bool {
        $u=$this->currentUser();
        if(!in_array($this->ctl->get_session('passkey_authentication_method'),['password','remember','passkey'],true)
            || $this->repo->passwordLoginDisabled((int)$u['id']))return false;
        $identity=$this->repo->identity((int)$u['id']);
        foreach($this->repo->active((int)$u['id'],$this->config['rp_id']) as $key){
            if(hash_equals($identity['user_handle'],(string)$key['user_handle']))return false;
        }
        return true;
    }
    private function registrationUser(): array {
        if($this->sessionRegistrationAllowed())return $this->currentUser();
        return $this->registrationExpires()>0 ? $this->currentUser() : $this->confirmed(true);
    }
    private function confirmed(bool $registration=false): array {
        $u=$this->currentUser(); $c=$this->ctl->get_session('passkey_confirm');
        $i=$this->repo->identity((int)$u['id']);
        if (!is_array($c) || ($registration ? ($c['registration_expires']??$c['expires']??0) : ($c['expires']??0))<time() || ($c['user_id']??0)!==(int)$u['id'] || !hash_equals($i['epoch'],(string)($c['epoch']??''))) throw new RuntimeException('もう一度本人確認してください。');
        if ((in_array($this->ctl->get_session('passkey_authentication_method'), ['onetimecode','managed_master'], true) || $this->repo->passwordLoginDisabled((int)$u['id'])) && ($c['kind'] ?? '') !== 'passkey') throw new RuntimeException('パスキーで本人確認してください。');
        if (($c['kind'] ?? '') === 'passkey') {
            $key = $this->repo->keys->get((int)($c['key_id'] ?? 0));
            if (!is_array($key) || (int)($key['status'] ?? 1) !== 0 || (int)$key['parent_id'] !== (int)$u['id'] || $key['rp_id'] !== $this->config['rp_id'] || !hash_equals($i['user_handle'], $key['user_handle'])) throw new RuntimeException('もう一度パスキーで本人確認してください。');
        }
        return $u;
    }
    private function response($credential, string $type): array {
        if (!is_array($credential) || ($credential['type']??'')!=='public-key' || !is_array($credential['response']??null)) throw new RuntimeException('認証を確認できませんでした。');
        $raw=self::decode($credential['rawId']??null,1023);
        if (!hash_equals(self::encode($raw),(string)($credential['id']??''))) throw new RuntimeException('認証を確認できませんでした。');
        $r=$credential['response']; $client=self::decode($r['clientDataJSON']??null,4096);
        $data=json_decode($client,true,16,JSON_THROW_ON_ERROR);
        if (($data['origin']??'')!==$this->config['origin'] || ($data['type']??'')!==$type || ($data['crossOrigin']??false)!==false || isset($data['topOrigin'])) throw new RuntimeException('認証を確認できませんでした。');
        return [$raw,$r,$client];
    }
    /** A reset link authorizes enrollment only; it never creates a login session. */
    public function prepareRecovery(string $token): void {
        if(!preg_match('/^[a-f0-9]{48}$/D',$token))throw new RuntimeException('登録用URLが無効か、有効期限が切れています。管理者に再発行を依頼してください。');
        $hash=hash('sha256',$token);
        $rows=$this->repo->users->select('password_reset_token_hash',$hash,true);
        if(count($rows)!==1)throw new RuntimeException('登録用URLが無効か、有効期限が切れています。管理者に再発行を依頼してください。');
        $u=$this->allowedUser((int)array_values($rows)[0]['id']);
        if((int)($u['password_reset_token_expires_at']??0)<=time())throw new RuntimeException('登録用URLが無効か、有効期限が切れています。管理者に再発行を依頼してください。');
        $i=$this->repo->identity((int)$u['id']);
        $this->ctl->set_session('passkey_pending',null);
        $this->ctl->set_session('passkey_recovery',['user_id'=>(int)$u['id'],'token_hash'=>$hash,'epoch'=>$i['epoch'],'rp'=>$this->config['rp_id'],'origin'=>$this->config['origin'],'expires'=>min(time()+self::REGISTRATION_TTL,(int)$u['password_reset_token_expires_at'])]);
    }
    public function recoveryUser(): array {
        $g=$this->ctl->get_session('passkey_recovery');
        $error='登録用URLが無効か、有効期限が切れています。管理者に再発行を依頼してください。';
        if(!is_array($g)||isset($g['new_handle'])||($g['expires']??0)<=time()||($g['expires']??0)>time()+self::REGISTRATION_TTL||($g['rp']??'')!==$this->config['rp_id']||($g['origin']??'')!==$this->config['origin'])throw new RuntimeException($error);
        $u=$this->allowedUser((int)($g['user_id']??0));$i=$this->repo->identity((int)$u['id']);
        if((int)($u['password_reset_token_expires_at']??0)<=time()||empty($u['password_reset_token_hash'])||!hash_equals((string)$u['password_reset_token_hash'],(string)($g['token_hash']??''))||!hash_equals($i['epoch'],(string)($g['epoch']??'')))throw new RuntimeException($error);
        return $u;
    }
    public function recoveryExpires(): int {$this->recoveryUser();return (int)$this->ctl->get_session('passkey_recovery')['expires'];}
    private function consumeRecoveryEnrollment(array $u): void {
        $this->repo->users->update(['id'=>$u['id'],'password_reset_token_hash'=>'','password_reset_token_expires_at'=>0,'password_reset_token_sent_at'=>0]);
    }
    public function issueTransfer(): array {
        $u=$this->currentUser();$id=(int)$u['id'];$i=$this->repo->identity($id);
        if (in_array($this->ctl->get_session('passkey_authentication_method'), ['onetimecode','managed_master'], true)) {
            throw new RuntimeException('通常のログイン後に発行してください。');
        }
        $this->repo->rate('device-issue:'.$id,5,900);
        foreach($this->repo->transfers->getall() as $old) {
            if ((int)$old['expires']<time())$this->repo->transfers->delete($old['id']);
            elseif((int)$old['user_id']===$id&&$old['rp_id']===$this->config['rp_id']){$old['status']=1;$this->repo->transfers->update($old);}
        }
        $token=self::encode(random_bytes(32));$pin=str_pad((string)random_int(0,9999),4,'0',STR_PAD_LEFT);$expires=time()+86400;
        $row=['user_id'=>$id,'token_hash'=>hash('sha256',$token),'pin_hash'=>hash_hmac('sha256',$pin,$token),'claim_hash'=>'','epoch'=>$i['epoch'],'user_handle'=>$i['user_handle'],'rp_id'=>$this->config['rp_id'],'expires'=>$expires,'attempts'=>0,'status'=>0];
        $this->repo->transfers->insert($row);
        return ['url'=>$this->ctl->get_APP_URL('passkey','transfer').'#'.$token,'pin'=>$pin,'expires'=>$expires];
    }
    public function claimTransfer(string $token,string $pin): void {
        $error='URLまたは確認コードが無効か、有効期限が切れています。元の端末で発行し直してください。';
        if(!preg_match('/^[A-Za-z0-9_-]{43}$/D',$token))throw new RuntimeException($error);
        $rows=$this->repo->transfers->select('token_hash',hash('sha256',$token),true);
        if(count($rows)!==1)throw new RuntimeException($error);$row=array_values($rows)[0];
        if((int)$row['status']!==0||(int)$row['expires']<=time()||(int)$row['attempts']>=5||$row['claim_hash']!==''||$row['rp_id']!==$this->config['rp_id'])throw new RuntimeException($error);
        $row['attempts']=(int)$row['attempts']+1;$this->repo->transfers->update($row);
        if(!preg_match('/^[0-9]{4}$/D',$pin)||!hash_equals($row['pin_hash'],hash_hmac('sha256',$pin,$token)))throw new RuntimeException($error);
        $u=$this->repo->user((int)$row['user_id']);$i=$this->repo->identity((int)$u['id']);
        if(!hash_equals($row['epoch'],$i['epoch'])||!hash_equals($row['user_handle'],$i['user_handle']))throw new RuntimeException($error);
        $proof=self::encode(random_bytes(32));$row['claim_hash']=hash('sha256',$proof);$this->repo->transfers->update($row);
        $this->ctl->set_session('passkey_device_grant',['id'=>(int)$row['id'],'proof'=>$proof,'expires'=>min(time()+self::REGISTRATION_TTL,(int)$row['expires'])]);
    }
    private function transferUser(): array {
        $g=$this->ctl->get_session('passkey_device_grant');$row=is_array($g)?$this->repo->transfers->get((int)($g['id']??0)):null;
        if(!is_array($g)||($g['expires']??0)<=time()||($g['expires']??0)>time()+self::REGISTRATION_TTL||!is_array($row)||(int)$row['status']!==0||(int)$row['expires']<=time()||$row['rp_id']!==$this->config['rp_id']||$row['claim_hash']===''||!hash_equals($row['claim_hash'],hash('sha256',(string)($g['proof']??''))))throw new RuntimeException('登録の有効期限が切れました。元の端末で発行し直してください。');
        $u=$this->repo->user((int)$row['user_id']);$i=$this->repo->identity((int)$u['id']);
        if(!hash_equals($row['epoch'],$i['epoch'])||!hash_equals($row['user_handle'],$i['user_handle']))throw new RuntimeException('ログイン状態が変更されました。発行し直してください。');
        return $u;
    }
    public function transferRegistration(): array {
        $u=$this->transferUser();$grant=$this->ctl->get_session('passkey_device_grant');
        $row=$this->repo->transfers->get((int)$grant['id']);
        return ['label'=>$this->keyLabel($u),'expires'=>min((int)$row['expires'],(int)$grant['expires'])];
    }
    public function manage(int $id, string $action, bool $confirmation=false): void {
        $ordinary=in_array($this->ctl->get_session('passkey_authentication_method'),['password','remember','passkey'],true);
        $u=$confirmation&&$ordinary?$this->currentUser():$this->confirmed();
        $key=$this->repo->keys->get($id);
        if (!is_array($key) || (int)($key['parent_id']??0)!==(int)$u['id']) throw new RuntimeException('操作できませんでした。');
        if ($action === 'revoke' && $this->repo->passwordLoginDisabled((int)$u['id']) && (int)$key['status'] === 0) {
            $identity = $this->repo->identity((int)$u['id']);
            $remaining = array_filter($this->repo->active((int)$u['id'], $key['rp_id']), static fn($r) => hash_equals($identity['user_handle'], $r['user_handle']));
            if (count($remaining) <= 1) throw new RuntimeException('ID/Passwordログインの停止中は、登録先の最後のパスキーを削除できません。先に別のパスキーを追加してください。');
        }
        if ($action==='revoke') { $key['status']=1; $key['revoked_at']=date('Y-m-d H:i:s'); }
        else throw new RuntimeException('操作を確認してください。');
        $this->repo->keys->update($key);
        $this->ctl->set_session('passkey_confirm',null);
    }
    public function rememberVerifiedPasskey(array $u): void {
        if ($this->verifiedKeyId === null) throw new RuntimeException('パスキー認証が必要です。');
        $identity=$this->repo->identity((int)$u['id']);
        $this->ctl->set_session('passkey_confirm', ['kind'=>'passkey','key_id'=>$this->verifiedKeyId,'user_id'=>(int)$u['id'],'epoch'=>$identity['epoch'],'expires'=>time()+300,'registration_expires'=>time()+self::REGISTRATION_TTL]);
    }
    public static function cookie(string $name, string $value, int $expires): bool {
        return setcookie($name,$value,['expires'=>$expires,'path'=>cookie_path(),'secure'=>true,'httponly'=>true,'samesite'=>'Lax']);
    }
    public static function clearAuth(Controller $ctl): void {
        $appcode=$ctl->get_session('appcode');
        foreach ($_SESSION as $window=>$state) {
            if (is_array($state) && (($state['appcode']??null)===$appcode || $window===$ctl->get_windowcode())) {
                foreach (['sliced_upload_key','login','app_admin','user_id','login_id','password','passkey_epoch','passkey_confirm','passkey_registration','passkey_recovery','passkey_pending','passkey_csrf','passkey_authentication_method','passkey_device_grant','passkey_mail_grant','passkey_password_choice','management_session_started','onetimecode_session_expires','onetimecode_form','managed_master_form','_DISPLAY','__AUTO_LOAD_MAIN_AREA'] as $key) unset($_SESSION[$window][$key]);
            }
        }
        foreach (['login_id','password','remember_me','login_status'] as $name) self::cookie($name,'',time()-3600);
        self::renewSession();
    }
}
