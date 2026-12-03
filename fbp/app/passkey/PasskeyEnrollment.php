<?php
/** Every registration path adds one key without rotating identity or login sessions. */
trait PasskeyEnrollment {
    public function registerOptions(bool $transfer=false,bool $recovery=false,bool $mail=false): object {
        $u=$mail?$this->mailEnrollmentUser():($recovery?$this->recoveryUser():($transfer?$this->transferUser():$this->registrationUser())); $i=$this->repo->identity((int)$u['id']);
        $keys=$this->repo->active((int)$u['id'],$this->config['rp_id']);
        if(count($keys)>=10) throw new RuntimeException('このサイトには10件まで登録できます。');
        $w=$this->webauthn();
        $label=$this->keyLabel($u);
        $handle=$i['user_handle'];
        // Permit another registration with the same provider. Keep old server records active;
        // exact credential IDs still have to be unique when verifying the new credential.
        $a=$w->getCreateArgs(self::decode($handle,32),$label,$label,120,true,true,null,[]);
        $a->publicKey->pubKeyCredParams=[(object)['type'=>'public-key','alg'=>-7]];
        $this->pending($mail?'mail-register':($recovery?'recovery-register':($transfer?'transfer-register':'register')),$w->getChallenge()->getBinaryString(),$u);
        return $a->publicKey;
    }
    public function register($credential,bool $transfer=false,bool $recovery=false,bool $mail=false): array {
        $p=$this->consume($mail?'mail-register':($recovery?'recovery-register':($transfer?'transfer-register':'register'))); $u=$mail?$this->mailEnrollmentUser():($recovery?$this->recoveryUser():($transfer?$this->transferUser():$this->registrationUser())); $i=$this->repo->identity((int)$u['id']);
        if ($p['user_id']!==(int)$u['id'] || !hash_equals($i['user_handle'],$p['handle']) || !hash_equals($i['epoch'],$p['epoch'])) throw new RuntimeException('認証を確認できませんでした。');
        [$raw,$r,$client]=$this->response($credential,'webauthn.create');
        $w=$this->webauthn();
        $result=$w->processCreate($client,self::decode($r['attestationObject']??null,16384),self::decode($p['challenge'],32),true,true);
        if(!hash_equals($raw,$result->credentialId) || ($result->isBackedUp && !$result->isBackupEligible)) throw new RuntimeException('認証を確認できませんでした。');
        $detail=openssl_pkey_get_details(openssl_pkey_get_public($result->credentialPublicKey));
        if (!$detail || $detail['type']!==OPENSSL_KEYTYPE_EC || ($detail['ec']['curve_name']??'')!=='prime256v1') throw new RuntimeException('この鍵の形式には対応していません。');
        $existing=$this->repo->keys->select(['rp_id','credential_id_hash'],[$this->config['rp_id'],hash('sha256',$raw)],true);
        if ($existing || count($this->repo->active((int)$u['id'],$this->config['rp_id']))>=10) throw new RuntimeException('登録済みの鍵、または登録上限です。');
        $transports=array_values(array_intersect(is_array($r['transports']??null)?$r['transports']:[],['usb','nfc','ble','hybrid','internal']));
        $row=['parent_id'=>$u['id'],'user_handle'=>$i['user_handle'],'rp_id'=>$this->config['rp_id'],'credential_id'=>self::encode($raw),'credential_id_hash'=>hash('sha256',$raw),'public_key'=>$result->credentialPublicKey,'algorithm'=>-7,'sign_count'=>$result->signatureCounter??0,'transports'=>json_encode($transports),'aaguid'=>bin2hex($result->AAGUID),'backup_eligible'=>(int)$result->isBackupEligible,'backup_state'=>(int)$result->isBackedUp,'label'=>$this->config['app_code'],'created_at'=>date('Y-m-d H:i:s'),'last_used_at'=>'','revoked_at'=>'','status'=>0];
        $row['label']=$this->keyLabel($u);
        if ($transfer) {
            // Consume before insertion: a partial write fails closed rather than permitting replay.
            $grant=$this->ctl->get_session('passkey_device_grant');$ticket=$this->repo->transfers->get($grant['id']);
            $ticket['status']=1;$this->repo->transfers->update($ticket);
            $this->ctl->set_session('passkey_device_grant',null);
        }
        if ($recovery) {
            // Legacy URLs remain one-use enrollment proofs; never rotate account identity.
            $this->consumeRecoveryEnrollment($u);
            $this->ctl->set_session('passkey_recovery',null);
        }
        if ($mail) $this->consumeMailEnrollment();
        $this->repo->keys->insert($row);
        $this->ctl->set_session('passkey_registration',null);
        if (!$mail && !$recovery && !$transfer && (int)($u['flg_password_change_required']??0)===1) {
            $this->repo->users->update(['id'=>$u['id'],'flg_password_change_required'=>0]);
            if (!$transfer) $this->ctl->set_session('flg_password_change_required',0);
        }
        $this->ctl->set_session('passkey_confirm',null);
        return ['user_id'=>(int)$u['id'],'email'=>(string)($u['email']??''),'label'=>$row['label'],'rp'=>$row['rp_id'],'created_at'=>$row['created_at']];
    }
}
