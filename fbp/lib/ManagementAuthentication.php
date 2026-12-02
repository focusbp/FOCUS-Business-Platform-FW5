<?php
require_once __DIR__.'/DspException.php';

/** A framework authentication boundary failure, distinct from policy refusals. */
final class ManagementAuthenticationRequired extends DspException {
    public function __construct() { parent::__construct('admin_session', 'authentication_required'); }
}

/** Authenticated user must enroll before accessing management data. */
final class ManagementPasskeyRegistrationRequired extends DspException {
    public function __construct() { parent::__construct('admin_session', 'passkey_registration_required'); }
}

/** Shared response for an absent/expired management session. Does not grant access. */
final class ManagementAuthentication {
    /** Mandatory menu enrollment notice; does not grant or revoke authentication. */
    public static function registrationPrompt(Controller $ctl, bool $respond = true): void {
        header('Cache-Control: no-store');
        $ctl->assign('base_template_dir',__DIR__.'/../Templates');
        require_once __DIR__.'/../app/passkey/PasskeyConfig.php';
        try{$config=PasskeyConfig::load($ctl);$appCode=$config['app_code'];}catch(Throwable $e){$appCode='';}
        $ctl->assign('passkey_prompt_appcode',$appCode);
        $ctl->assign('passkey_prompt_register_url',$ctl->get_APP_URL('passkey','page'));
        $ctl->show_multi_dialog('passkey-required',__DIR__.'/../Templates/_passkey_registration_prompt.tpl','パスキーを登録してください',520,null,['modal_flg'=>1]);
        if ($respond) $ctl->res();
    }
    public static function respond(Controller $ctl, ?string $location = null): void {
        $location ??= $ctl->get_APP_URL('login', 'page');
        header('Cache-Control: no-store');
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
            header('Location: '.$location);
            return;
        }
        header('Content-Type: application/json; charset=UTF-8');
        if (($_POST['class'] ?? '') === 'lang') {
            echo json_encode([]);
            return;
        }
        fbp_store_pending_auto_load_main_area($ctl);
        echo json_encode(['location'=>$location]);
    }
}
