<?php

/** Framework-owned OAuth entry. Banking operations are available through Client only. */
class gmo_aozora {
    function __construct(Controller $ctl) {
        $ctl->set_check_login(false);
        $ctl->set_dsp_channel('admin');
    }
    private function admin(Controller $ctl): void {
        if (!$ctl->verify_management_session() || !$ctl->is_app_admin() || !$ctl->authorize_management_access('setting', 'page')) {
            throw new DomainException('管理者としてログインしてください。');
        }
    }
    public function migrate_storage(Controller $ctl): array {
        if (PHP_SAPI !== 'cli') throw new DomainException('CLI only');
        $result = $ctl->create_gmo_aozora()->migrate_storage();
        $ctl->set_session('setting', $ctl->db('setting','setting')->get(1) ?: []);
        $ctl->stop_res = true;
        echo json_encode(['ok'=>true]+$result, JSON_THROW_ON_ERROR);
        return $result;
    }
    public function storage_check(Controller $ctl): array {
        if (PHP_SAPI !== 'cli') throw new DomainException('CLI only');
        $result = $ctl->create_gmo_aozora()->storage_status();
        $ctl->stop_res = true;
        echo json_encode(['ok'=>true]+$result, JSON_THROW_ON_ERROR);
        return $result;
    }
    public function cleanup_expired(Controller $ctl): array {
        if (PHP_SAPI !== 'cli') throw new DomainException('CLI only');
        $result = $ctl->create_gmo_aozora()->cleanup_expired();
        $ctl->stop_res = true;
        echo json_encode(['ok'=>true]+$result, JSON_THROW_ON_ERROR);
        return $result;
    }
    private function post(Controller $ctl): void {
        $this->admin($ctl);
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') throw new DomainException('設定画面から操作してください。');
    }
    private function fail(Controller $ctl, Throwable $e): void {
        $ctl->show_notification_text($e instanceof DomainException ? $e->getMessage() : '銀行APIの操作に失敗しました。設定・認可状態を確認してください。');
    }
    function start(Controller $ctl): void {
        try {
            $this->post($ctl);
            $bank = $ctl->create_gmo_aozora();
            $state = bin2hex(random_bytes(32));
            $url = $bank->get_authorization_url($state);
            foreach ($_SESSION['gmo_aozora_pending'] ?? [] as $key => $value) if (($value['expires'] ?? 0) < time()) unset($_SESSION['gmo_aozora_pending'][$key]);
            while (count($_SESSION['gmo_aozora_pending'] ?? []) >= 5) array_shift($_SESSION['gmo_aozora_pending']);
            $_SESSION['gmo_aozora_pending'][$state] = [
                'window' => $ctl->get_windowcode(), 'user' => (int)$ctl->get_login_user_id(),
                'epoch' => (string)$ctl->get_session('passkey_epoch'), 'expires' => time() + 600,
                'config' => $bank->configuration_fingerprint(), 'redirect_uri' => $bank->get_redirect_uri(),
            ];
            $ctl->res_redirect($url);
        } catch (Throwable $e) { $this->fail($ctl, $e); }
    }
    function callback(Controller $ctl): void {
        header('Cache-Control: no-store');
        header('Referrer-Policy: no-referrer');
        header('Content-Type: text/html; charset=UTF-8');
        $ctl->stop_res = true;
        $returnUrl = '';
        $message = '銀行との接続に失敗しました。システム設定から再度接続してください。';
        try {
            $state = $ctl->GET('state');
            if (!is_string($state) || !preg_match('/^[a-f0-9]{64}$/D', $state)) throw new DomainException('invalid_state');
            $pending = $_SESSION['gmo_aozora_pending'][$state] ?? null;
            unset($_SESSION['gmo_aozora_pending'][$state]);
            if (!$pending || $pending['expires'] < time()) throw new DomainException('expired_state');
            $ctl->set_windowcode($pending['window']);
            $this->admin($ctl);
            $returnUrl = $ctl->get_APP_URL('base', 'page');
            if ($pending['user'] !== (int)$ctl->get_login_user_id() || !hash_equals($pending['epoch'], (string)$ctl->get_session('passkey_epoch'))) throw new DomainException('session_changed');
            $bank = $ctl->create_gmo_aozora();
            if (!hash_equals($pending['config'], $bank->configuration_fingerprint()) || !hash_equals($pending['redirect_uri'], $bank->get_redirect_uri())) throw new DomainException('config_changed');
            if ($ctl->GET('error')) throw new DomainException('authorization_denied');
            $code = $ctl->GET('code');
            if (!is_string($code)) throw new DomainException('invalid_code');
            $bank->exchange_authorization_code($code);
            $message = '銀行との接続が完了しました。システム設定で接続テストを実行できます。';
        } catch (Throwable $e) { http_response_code(400); }
        // Do not render the authorization code, state, provider errors or tokens.
        echo '<!doctype html><html lang="ja"><meta charset="UTF-8"><meta name="referrer" content="no-referrer"><title>GMOあおぞらネット銀行</title><p>'.htmlspecialchars($message, ENT_QUOTES, 'UTF-8').'</p>';
        if ($returnUrl !== '') echo '<p><a href="'.htmlspecialchars($returnUrl, ENT_QUOTES, 'UTF-8').'">管理画面へ戻る</a></p>';
        echo '</html>';
    }
    function connection_test(Controller $ctl): void {
        try {
            $this->post($ctl);
            $bank = $ctl->create_gmo_aozora();
            $result = $bank->get_balances();
            if (!isset($result['balances']) || !is_array($result['balances'])) throw new RuntimeException('Invalid balance response');
            $ctl->show_notification_text(($bank->is_sunabar() ? 'sunabar' : '本番').'の残高照会に成功しました。');
        } catch (Throwable $e) { $this->fail($ctl, $e); }
    }
    function disconnect(Controller $ctl): void {
        try {
            $this->post($ctl);
            $ctl->create_gmo_aozora()->disconnect();
            unset($_SESSION['gmo_aozora_pending']);
            $ctl->show_notification_text('保存済みの銀行認可を解除しました。銀行側の連携解除は銀行サイトで行ってください。');
            $ctl->res_reload();
        } catch (Throwable $e) { $this->fail($ctl, $e); }
    }
}
