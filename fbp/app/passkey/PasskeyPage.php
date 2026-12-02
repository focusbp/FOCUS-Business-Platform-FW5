<?php
/** Enrollment/recovery view shared by services implementing the current registration policy. */
trait PasskeyPage {
    function page(Controller $ctl,bool $transfer=false) {
        if (!$transfer && ($ctl->GET('view') === 'login' || (!$ctl->get_session('login') && $ctl->GET('view') !== 'recovery'))) {
            $ctl->res_redirect($ctl->get_APP_URL('login','page'));
            return;
        }
        $ctl->assign('passkey_restart_url',$ctl->get_APP_URL('login','registration_start'));
        $ctl->assign('passkey_restart_csrf',ManagementCsrf::token($ctl->dirs->datadir));
        $ctl->assign('passkey_restart_window',$ctl->get_windowcode());
        try {
            $s=$this->passkeyService($ctl);
            $recovery=!$transfer&&$ctl->GET('view')==='recovery';
            $logged=$recovery||!$transfer&&$ctl->GET('view')!=='login'&&(bool)$ctl->get_session('login');
            $registration=null;
            if($transfer&&$ctl->get_session('passkey_device_grant')) {
                try {$registration=$s->transferRegistration();}catch(RuntimeException $e){$ctl->set_session('passkey_device_grant',null);}
            }
            $ctl->assign('passkey_transfer',$transfer);
            $ctl->assign('passkey_login_url',$ctl->get_APP_URL('login','page'));
            $ctl->assign('passkey_transfer_expires',$registration['expires']??0);
            $keys=[];
            $registered=false;
            if ($logged) {
                $u=$recovery?$s->recoveryUser():$s->currentUser();
                if ($ctl->GET('view') === 'password-login') {
                    $next=$s->passwordChoicePending()?$s->choosePasswordLogin('continue'):$ctl->get_APP_URL('base','page');
                    $ctl->res_redirect($next);
                    return;
                }
                $identity = $s->repo->identity((int)$u['id']);
                $registered = !$recovery&&array_filter($s->repo->active((int)$u['id'], $s->config['rp_id']),
                    static fn($key) => hash_equals($identity['user_handle'], (string)$key['user_handle']));
                if ($registered && $ctl->GET('view') === 'choice') {
                    $ctl->res_redirect($ctl->get_APP_URL('base', 'page'));
                    return;
                }
                foreach (($recovery?[]:$s->repo->owned((int)$u['id'])) as $key) {
                    $keys[]=['id'=>$key['id'],'label'=>$s->keyLabel($u),'rp_id'=>$key['rp_id'],'current'=>$key['rp_id']===$s->config['rp_id'],'status'=>(int)$key['status'],'created_at'=>$key['created_at'],'last_used_at'=>$key['last_used_at']];
                }
            }
            $ctl->assign('pk', ['recovery'=>$recovery,'requires_confirmation'=>!in_array($ctl->get_session('passkey_authentication_method'),['password','remember','passkey'],true),'session_registration_allowed'=>$logged&&!$recovery&&$s->sessionRegistrationAllowed(),'registration_expires'=>$logged?($recovery?$s->recoveryExpires():$s->registrationExpires()):0,'password_disabled'=>$logged && $s->repo->passwordLoginDisabled((int)$u['id']),'app_code'=>$s->config['app_code'],'choice'=>$logged && $ctl->GET('view')==='choice','registered'=>(bool)$registered,'manage'=>$ctl->GET('view')==='manage' && (bool)$registered,'manage_url'=>$ctl->get_APP_URL('passkey','page',['view'=>'manage']),'register_url'=>$ctl->get_APP_URL('passkey','page'),'logged'=>$logged,'keys'=>$keys,'rp'=>$s->config['rp_id'],'csrf'=>$s->csrf(),'window'=>$ctl->get_windowcode(),'cookie_path'=>parse_url($ctl->get_APP_URL(),PHP_URL_PATH),'endpoint'=>$ctl->get_APP_URL('passkey','api'),'base'=>$ctl->get_APP_URL('base','page'),'login'=>$ctl->get_APP_URL('login','page')]);
            $ctl->assign('passkey_registration_label',$registration['label']??($logged?$s->keyLabel($u):$s->config['app_code']));
            $ctl->display('page.tpl');
        } catch(Throwable $e) {
            http_response_code(403);
            if($ctl->GET('view')==='recovery'){$ctl->assign('err_token','登録用URLが無効か、有効期限が切れています。管理者に再発行を依頼してください。');$ctl->display('error.tpl');return;}
            $ctl->display(__DIR__.'/../../Templates/_passkey_registration_restart.tpl');
        }
    }
}
