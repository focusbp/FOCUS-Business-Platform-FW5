<?php
require_once __DIR__.'/PasskeyService.php';
require_once __DIR__.'/../../lib/ManagementCsrf.php';
class passkey {
    function __construct(Controller $ctl) {
        $ctl->set_check_login(false);
        header('Cache-Control: no-store');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: no-referrer');
    }
    function emergency_cli_recovery(Controller $ctl) {
        if (PHP_SAPI !== 'cli' || !defined('PASSKEY_ADMIN_RECOVERY_CONFIRMED') || PASSKEY_ADMIN_RECOVERY_CONFIRMED !== true) {
            http_response_code(403);
            throw new RuntimeException('CLI only.');
        }
        $repo=new PasskeyRepository($ctl);
        $repo->recoverAdmin(PASSKEY_ADMIN_RECOVERY_USER_ID);
        define('PASSKEY_ADMIN_RECOVERY_COMPLETED',true);
        echo "管理者パスキーをリセットしました。現在のID／Passwordでログインし、パスキーを再登録してください。\n";
    }
    function menu_status(Controller $ctl) {
        try {
            $s=new PasskeyService($ctl);$s->checkPost();$u=$s->currentUser();
        } catch(Throwable $e) {
            $ctl->res_redirect($ctl->get_APP_URL('login','page'));return;
        }
        if(!PasskeyConfig::menuEnrollmentRequired($ctl)
            || in_array($ctl->get_session('passkey_authentication_method'),['onetimecode','managed_master'],true))self::json(['passkey_menu_allowed'=>true]);
        $i=$s->repo->identity((int)$u['id']);
        foreach($s->repo->active((int)$u['id'],$s->config['rp_id']) as $key){
            if(hash_equals($i['user_handle'],(string)$key['user_handle']))self::json(['passkey_menu_allowed'=>true]);
        }
        require_once __DIR__.'/../../lib/ManagementAuthentication.php';
        ManagementAuthentication::registrationPrompt($ctl);exit;
    }
    function page(Controller $ctl,bool $transfer=false) {
        if (!$transfer && ($ctl->GET('view') === 'login' || (!$ctl->get_session('login') && $ctl->GET('view') !== 'recovery'))) {
            $ctl->res_redirect($ctl->get_APP_URL('login','page'));
            return;
        }
        $ctl->assign('passkey_restart_url',$ctl->get_APP_URL('login','registration_start'));
        $ctl->assign('passkey_restart_csrf',ManagementCsrf::token($ctl->dirs->datadir));
        $ctl->assign('passkey_restart_window',$ctl->get_windowcode());
        try {
            $s=new PasskeyService($ctl);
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
    function api(Controller $ctl) {
        $action=(string)$ctl->POST('action');
        try {
            $s=new PasskeyService($ctl); $s->checkPost();
            if (in_array($action,['recovery_register_options','recovery_register_verify','login_start','login_options','login_verify','register_options','register_verify','confirm_options','confirm_verify','transfer_claim','transfer_register_options','transfer_register_verify'],true)) $s->throttle($action);
            switch ($action) {
                case 'transfer_issue':
                    $result=$s->issueTransfer();
                    require_once __DIR__.'/PasskeyRegistrationMail.php';
                    PasskeyRegistrationMail::sendTransfer($ctl,$result);
                    unset($result['pin'],$result['email'],$result['label']);break;
                case 'transfer_claim': $s->claimTransfer((string)$ctl->POST('token'),(string)$ctl->POST('pin'));$result=$s->transferRegistration();break;
                case 'transfer_register_options': $result=['options'=>$s->registerOptions(true)];break;
                case 'transfer_register_verify':
                    $registration=$s->register(json_decode((string)$ctl->POST('credential'),true,32,JSON_THROW_ON_ERROR),true);
                    $result=['registered'=>true,'notification'=>$this->notifyRegistration($ctl,$registration)];break;
                case 'confirm_options': $result=['options'=>$s->confirmationOptions()]; break;
                case 'confirm_verify':
                    $s->confirmPasskey(json_decode((string)$ctl->POST('credential'),true,32,JSON_THROW_ON_ERROR)); $result=[]; break;
                case 'password_login_choice': $result=['redirect'=>$s->choosePasswordLogin((string)$ctl->POST('choice'))]; break;
                case 'confirm': $s->confirm($ctl->POST('password')); $result=[]; break;
                case 'recovery_register_options': $result=['options'=>$s->registerOptions(false,true)];break;
                case 'recovery_register_verify':
                    $registration=$s->register(json_decode((string)$ctl->POST('credential'),true,32,JSON_THROW_ON_ERROR),false,true);
                    $result=['registered'=>true,'notification'=>$this->notifyRegistration($ctl,$registration),'csrf'=>$s->csrf()];break;
                case 'register_options': $result=['options'=>$s->registerOptions()]; break;
                case 'register_verify':
                    $registration=$s->register(json_decode((string)$ctl->POST('credential'),true,32,JSON_THROW_ON_ERROR));
                    $result=['registered'=>true,'notification'=>$this->notifyRegistration($ctl,$registration)]; break;
                case 'login_start':
                    // The explicit button starts a fresh login without leaving the login screen.
                    PasskeyService::clearAuth($ctl);
                    ManagementCsrf::forget($ctl->dirs->datadir);
                    $result=['csrf'=>$s->csrf(),'options'=>$s->loginOptions()]; break;
                case 'login_options': $result=['options'=>$s->loginOptions()]; break;
                case 'login_verify':
                    $user=$s->authenticate(json_decode((string)$ctl->POST('credential'),true,32,JSON_THROW_ON_ERROR));
                    // Keep only trusted OAuth return state; renew the PHP session before login.
                    PasskeyService::clearAuth($ctl);
                    require_once $ctl->dirs->get_class_dir('login').'/login.php';
                    $_POST['_call_from']='appcon';
                    $login=new login($ctl); $login->login_ok($ctl,$user,(string)$user['login_id'],'','passkey');
                    ob_start(); $ctl->res(); $response=json_decode(ob_get_clean(),true);
                    if (!$ctl->get_session('login') || empty($response['location'])) throw new RuntimeException('通常のログインからお試しください。');
                    $s->rememberVerifiedPasskey($user);
                    $ctl->set_session('passkey_password_choice',null);
                    $result=['redirect'=>$response['location']];
                    break;
                case 'revoke':
                    $s->manage((int)$ctl->POST('id'),$action,$ctl->POST('confirmed')==='1'); $result=[]; break;
                case 'registration_restart':
                    $s->currentUser(); PasskeyService::clearAuth($ctl);
                    $result=['redirect'=>$ctl->get_APP_URL('login','page')]; break;
                case 'logout':
                    // CSRF-protected sign-out also finishes transfer/recovery enrollment.
                    PasskeyService::clearAuth($ctl);
                    $result=['redirect'=>$ctl->get_APP_URL('login','page')]; break;
                default: throw new RuntimeException('操作を確認してください。');
            }
            error_log('passkey: success action='.$action.' user='.(int)$ctl->get_session('user_id'));
            self::json(['ok'=>true]+$result);
        } catch(Throwable $e) {
            // Do not log credentials, clientData, signatures or raw POST bodies.
            error_log('passkey: operation_failed action='.(in_array($action,['recovery_register_options','recovery_register_verify','confirm','register_options','register_verify','login_start','login_options','login_verify','confirm_options','confirm_verify','password_login_choice','rename','revoke','registration_restart','logout'],true)?$action:'unknown'));
            $message=($e instanceof RuntimeException && !($e instanceof \lbuchs\WebAuthn\WebAuthnException))?$e->getMessage():'認証を確認できませんでした。もう一度お試しください。';
            $restart=false;
            if(in_array($action,['register_options','register_verify','registration_restart'],true) && isset($s)) {
                try {
                    $user=$s->currentUser();$identity=$s->repo->identity((int)$user['id']);
                    $registered=array_filter($s->repo->active((int)$user['id'],$s->config['rp_id']),
                        static fn($key)=>hash_equals($identity['user_handle'],(string)$key['user_handle']));
                    $restart=!$registered && !$s->sessionRegistrationAllowed() && $s->registrationExpires()===0;
                } catch(Throwable $ignored) { $restart=true; }
            }
            if($restart)$message='ログイン状態または本人確認の有効期限が切れました。ログインし直して、パスキーを登録してください。';
            self::json(['ok'=>false,'message'=>$message,'registration_restart_required'=>$restart],400);
        }
    }
    private function notifyRegistration(Controller $ctl,array $registration): string {
        require_once __DIR__.'/PasskeyRegistrationMail.php';
        return PasskeyRegistrationMail::send($ctl,$registration);
    }
    function transfer(Controller $ctl) {
        header('Referrer-Policy: no-referrer');header("Cache-Control: no-store");
        $this->page($ctl,true);
    }
    function device_issue(Controller $ctl) {
        $s=new PasskeyService($ctl);$s->currentUser();
        $ctl->assign('share_url','');
        $ctl->assign('share_url_help','確認コードを登録メールアドレスへ送信しました。');
        $ctl->assign('share_url_open_label','パスキー登録画面を開く');
        $ctl->assign('device_endpoint',$ctl->get_APP_URL('passkey','api'));
        $ctl->assign('device_csrf',$s->csrf());$ctl->assign('device_window',$ctl->get_windowcode());
        $ctl->show_multi_dialog('passkey-device','device_issue.tpl','他の端末にパスキーを設定する',650);
    }
    private static function json(array $data,int $status=200): void {
        http_response_code($status); header('Content-Type: application/json; charset=UTF-8');
        echo json_encode($data,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR); exit;
    }
}
