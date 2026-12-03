<?php
require_once __DIR__.'/PasskeyMailEnrollmentPage.php';
require_once __DIR__.'/PasskeyPage.php';
require_once __DIR__.'/PasskeyApi.php';
require_once __DIR__.'/PasskeyService.php';
require_once __DIR__.'/../../lib/ManagementCsrf.php';
class passkey {
    use PasskeyMailEnrollmentPage;
    use PasskeyApi, PasskeyPage;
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
    protected function passkeyService(Controller $ctl) { return new PasskeyService($ctl); }
    protected function deliverTransfer(Controller $ctl,array $result): array {
        require_once __DIR__.'/PasskeyRegistrationMail.php';
        PasskeyRegistrationMail::sendTransfer($ctl,$result);
        unset($result['pin'],$result['email'],$result['label']);return $result;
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
