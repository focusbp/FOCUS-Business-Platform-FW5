<?php
require_once __DIR__.'/../../lib/ManagementCsrf.php';
require_once __DIR__.'/../../lib/PasskeyDiagnostics.php';
/** Shared HTTP protocol. Implement service and delivery adapters in the application. */
trait PasskeyApi {
    protected function passkeyRecoverySupported(): bool { return true; }
    protected function passkeyLogoutRequiresUser(): bool { return false; }
    function api(Controller $ctl) {
        $action=(string)$ctl->POST('action');
        $started=microtime(true); $checked=false;
        try {
            $s=$this->passkeyService($ctl); $s->checkPost(); $checked=true;
            if (in_array($action,['recovery_register_options','recovery_register_verify','login_start','login_options','login_verify','register_options','register_verify','confirm_options','confirm_verify','transfer_claim','transfer_register_options','transfer_register_verify'],true)) $s->throttle($action);
            if (!$this->passkeyRecoverySupported() && str_starts_with($action,'recovery_')) throw new RuntimeException('操作を確認してください。');
            switch ($action) {
                case 'mail_request':
                    $s->requestMailEnrollment((string)$ctl->POST('email'));$result=[];break;
                case 'mail_status':
                    $result=$s->mailEnrollmentStatus();break;
                case 'mail_claim':
                    $s->throttle('mail_claim');$result=$s->claimMailEnrollment((string)$ctl->POST('token'));break;
                case 'mail_register_options':
                    $s->throttle('mail_register');$result=['options'=>$s->registerOptions(false,false,true)];break;
                case 'mail_register_verify':
                    $s->throttle('mail_register');
                    $registration=$s->register(json_decode((string)$ctl->POST('credential'),true,32,JSON_THROW_ON_ERROR),false,false,true);
                    $result=['registered'=>true,'notification'=>$this->notifyRegistration($ctl,$registration)];break;
                case 'diagnostic':
                    $s->throttle('diagnostic');PasskeyDiagnostics::client($ctl->POST('diagnostic'));$result=[];break;
                case 'transfer_issue':
                    $result=$this->deliverTransfer($ctl,$s->issueTransfer());break;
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
                    $s::clearAuth($ctl);
                    ManagementCsrf::forget($ctl->dirs->datadir);
                    $result=['csrf'=>$s->csrf(),'options'=>$s->loginOptions()]; break;
                case 'login_options': $result=['options'=>$s->loginOptions()]; break;
                case 'login_verify':
                    $user=$s->authenticate(json_decode((string)$ctl->POST('credential'),true,32,JSON_THROW_ON_ERROR));
                    // Keep only trusted OAuth return state; renew the PHP session before login.
                    $s::clearAuth($ctl);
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
                    $s->currentUser(); $s::clearAuth($ctl);
                    $result=['redirect'=>$ctl->get_APP_URL('login','page')]; break;
                case 'logout':
                    if ($this->passkeyLogoutRequiresUser()) $s->currentUser();
                    // CSRF-protected sign-out also finishes transfer/recovery enrollment.
                    $s::clearAuth($ctl);
                    $result=['redirect'=>$ctl->get_APP_URL('login','page')]; break;
                default: throw new RuntimeException('操作を確認してください。');
            }
            PasskeyDiagnostics::server($ctl,$action,$started,$checked);
            error_log('passkey: success action='.$action.' user='.(int)$ctl->get_session('user_id'));
            self::json(['ok'=>true]+$result);
        } catch(Throwable $e) {
            PasskeyDiagnostics::server($ctl,$action,$started,$checked,$e);
            // Do not log credentials, clientData, signatures or raw POST bodies.
            error_log('passkey: operation_failed action='.(in_array($action,['mail_request','mail_claim','mail_status','mail_register_options','mail_register_verify','recovery_register_options','recovery_register_verify','confirm','register_options','register_verify','login_start','login_options','login_verify','confirm_options','confirm_verify','password_login_choice','rename','revoke','registration_restart','logout'],true)?$action:'unknown'));
            $message=($e instanceof RuntimeException && !($e instanceof \lbuchs\WebAuthn\WebAuthnException))?$e->getMessage():'認証を確認できませんでした。もう一度お試しください。';
            $restart=false;
            if($this->passkeyRecoverySupported() && in_array($action,['register_options','register_verify','registration_restart'],true) && isset($s)) {
                try {
                    $user=$s->currentUser();$identity=$s->repo->identity((int)$user['id']);
                    $registered=array_filter($s->repo->active((int)$user['id'],$s->config['rp_id']),
                        static fn($key)=>hash_equals($identity['user_handle'],(string)$key['user_handle']));
                    $restart=!$registered && !$s->sessionRegistrationAllowed() && $s->registrationExpires()===0;
                } catch(Throwable $ignored) { $restart=true; }
            }
            if($restart)$message='ログイン状態または本人確認の有効期限が切れました。ログインし直して、パスキーを登録してください。';
            self::json(['ok'=>false,'message'=>$message,'registration_restart_required'=>$restart]+($checked?['csrf'=>$s->csrf()]:[]),400);
        }
    }
}
