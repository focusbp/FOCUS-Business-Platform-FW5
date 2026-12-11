<?php
require_once __DIR__.'/DefaultLoginProcess.php';
require_once __DIR__.'/PasswordLoginPage.php';
require_once __DIR__.'/../../lib/ManagementCsrf.php';

/** Shared login flow. Thin application entry classes retain template and guard routing. */
class LoginController {
    use PasswordLoginPage;
    protected $ffm_user;
    protected $passkey_repository;
    protected LoginProcessInterface $loginProcess;
    protected LoginBackend $loginBackend;
    protected string $remember_me_cookie_name = 'remember_me';
    protected int $remember_me_ttl = 2592000;

    protected function createLoginProcess(Controller $ctl): LoginProcessInterface {
        return LoginProcessLoader::load($ctl);
    }
    public function __construct(Controller $ctl) {
        $this->loginCtl = $ctl;
        // Internal completion must retain the DSP channel of the authenticated caller.
        if ($ctl->get_classname() === 'login') $ctl->set_check_login(false);
        $this->loginProcess = $this->createLoginProcess($ctl);
        $this->loginBackend = $b = $this->loginProcess->backend();
        $this->passkey_repository = $b->repository();
        $this->ffm_user = $this->passkey_repository->users;
        $ctl->assign('password_login_languages', $b->passwordLanguages);
        $ctl->assign('password_login_url', $ctl->get_APP_URL('login', 'password_page'));
        if ($b->ajaxForm) $ctl->assign('passkey_start_csrf', ManagementCsrf::token($ctl->dirs->datadir));
        // Passkeys are always enabled; invalid configuration must not select a legacy login screen.
        $ctl->assign('passkey_url', $ctl->get_APP_URL('login', 'page'));
        $ctl->assign('passkey_mail_url', preg_replace('/^http:/', 'https:', $ctl->get_APP_URL('passkey', 'mail_request')));
        $ctl->assign('passkey_login_error', '');
        $ctl->assign('passkey_login', ['app_code'=>'', 'endpoint'=>'', 'csrf'=>'', 'window'=>'', 'cookie_path'=>'']);
        try {
            $service = $b->service();
            $ctl->assign('passkey_login', [
                'app_code'=>$service->config['app_code'], 'endpoint'=>$ctl->get_APP_URL('passkey', 'api'),
                'csrf'=>$service->csrf(), 'window'=>$ctl->get_windowcode(),
                'cookie_path'=>parse_url($ctl->get_APP_URL(), PHP_URL_PATH),
            ]);
        } catch (Throwable $e) {
            $ctl->assign('passkey_login_error', 'ログイン設定を確認する必要があります。「パスキー設定相談」からお問い合わせください。');
        }
    }
    public function page(Controller $ctl) {
        header('Cache-Control: no-store');
        $names = $this->loginBackend->remember ? ['password'] : ['password','login_list','remember_me','login_status'];
        foreach ($names as $name) if (isset($_COOKIE[$name])) $this->loginBackend->serviceClass::cookie($name, '', time()-3600);
        $ctl->assign('password', ''); $ctl->assign('login_list', []);
        $ctl->display('login.tpl');
    }
    public function check(Controller $ctl) {
        $id = $ctl->POST('login_id'); $password = $ctl->POST('password');
        $valid = is_string($id) && $id !== '' && strlen($id) <= 255
            && is_string($password) && $password !== '' && strlen($password) <= 4096;
        $user = $valid ? $this->loginProcess->authenticate($ctl, $id, $password) : null;
        if (is_array($user)) { $this->login_ok($ctl, $user, (string)$user['login_id'], $password); return; }
        $ctl->assign('login_id', is_string($id) ? $id : '');
        $ctl->assign('password', '');
        $ctl->assign('err_password', $this->loginBackend->failureMessage());
        $ctl->assign('flg_login_logo', $ctl->is_saved_file('login_logo'));
        if ($this->loginBackend->ajaxForm && $ctl->POST('_call_from') === 'appcon') $ctl->reload_area('#form', $ctl->fetch('form.tpl'));
        else $this->password_page($ctl);
    }
    public function login_ok(Controller $ctl, $user, $login_id = '', $password = '', string $authentication = 'password') {
        $b = $this->loginBackend;
        if (!in_array($authentication, ['password','passkey','remember','managed_master','onetimecode'], true)
            || ($authentication === 'remember' && !$b->remember)
            || ($authentication === 'onetimecode' && !$b->onetimecode)) throw new RuntimeException('Unsupported authentication.');
        $codeLogin = in_array($authentication, ['managed_master','onetimecode'], true);
        if ($authentication === 'managed_master' && (!class_exists($b->managedClass, false) || !$b->managedClass::hasGrant($ctl, (int)$user['id']))) throw new RuntimeException('Managed login grant required.');
        if ($authentication === 'onetimecode' && (!class_exists('OnetimecodeService', false) || !OnetimecodeService::hasGrant($ctl, (int)$user['id']))) throw new RuntimeException('One-time login grant required.');
        if ($b->validateHostBeforeSession && !$codeLogin && $authentication !== 'remember') {
            try { $config = $b->configClass::load($ctl); }
            catch (PasskeyHostNotAllowedException $e) {
                $ctl->assign('login_id', $login_id); $ctl->assign('password', ''); $ctl->assign('err_password', $e->getMessage());
                if ($b->ajaxForm && $ctl->POST('_call_from') === 'appcon') $ctl->reload_area('#form', $ctl->fetch('form.tpl'));
                else $this->password_page($ctl);
                return;
            }
        }
        // Open participants before refreshing the facts used to establish the session.
        $repo = $b->repository();
        $user = $b->user($repo, (int)$user['id']);
        if (!$user) { $ctl->res_redirect($ctl->get_APP_URL('login', 'page')); return; }
        if ($authentication === 'managed_master') $b->assertMaster($user);
        $identity = $repo->identity((int)$user['id']);
        if ((int)$identity['password_login_disabled'] === 1 && $authentication !== 'passkey' && !$codeLogin) {
            $ctl->res_redirect($ctl->get_APP_URL($b->passwordDisabledClass, 'page')); return;
        }
        if ($this->defer_login_to_app_guard($ctl, $user, $login_id, $password)) return;
        $b->startSession();
        if ($b->ajaxForm) ManagementCsrf::forget($ctl->dirs->datadir);
        foreach ($user as $key=>$value) $ctl->set_session($key === 'id' ? 'user_id' : $key, $value);
        $ctl->set_session('login', true);
        $ctl->set_session('sliced_upload_key', null);
        $ctl->set_session('app_admin', (int)$user['type'] === 0);
        $ctl->set_session('passkey_epoch', $identity['epoch']);
        $ctl->set_session('passkey_authentication_method', $authentication);
        $ctl->set_session($b->expiryKey, $codeLogin ? time()+1800 : null);
        $b->serviceClass::cookie('login_id', $ctl->encrypt($login_id), time()+$this->remember_me_ttl);
        if ($b->remember && !$codeLogin && (int)$identity['password_login_disabled'] === 0) {
            $b->serviceClass::cookie('login_status', 'logined', time()+$this->remember_me_ttl);
            $this->set_remember_me_cookie($ctl, $login_id);
        } elseif ($b->remember) {
            foreach (['remember_me','login_status'] as $name) $b->serviceClass::cookie($name, '', time()-3600);
        }
        $ctl->set_session('passkey_confirm', null); $ctl->set_session('passkey_registration', null);
        if ($authentication === 'password') $b->service()->rememberRegistrationLogin($password);
        if (!$codeLogin && ($authentication !== 'remember' || $b->registerRemember)) {
            $config ??= $b->configClass::load($ctl);
            $keys = array_filter($repo->active((int)$user['id'], $config['rp_id']),
                static fn($key)=>hash_equals($identity['user_handle'], (string)$key['user_handle']));
            if (!$keys) { $ctl->res_redirect($ctl->get_APP_URL('passkey', 'page')); return; }
        }
        $return = $b->oauthReturn ? $this->consume_mcp_oauth_return_url($ctl) : '';
        if ($return !== '') { $ctl->res_redirect($return); return; }
        if ($b->supportReturn) {
            require_once __DIR__.'/../../lib/SupportSsoLoginReturn.php';
            $return = SupportSsoLoginReturn::consume($ctl);
            if ($return !== '') { $ctl->res_redirect($return); return; }
        }
        $url = $b->baseUrl();
        $ctl->res_redirect($codeLogin ? preg_replace('/^http:/', 'https:', $url) : $url);
    }
    public function managed_master(Controller $ctl) {
        $b = $this->loginBackend;
        require_once $b->managedFile;
        $ctl->stop_res = true;
        header('Cache-Control: no-store'); header('Referrer-Policy: same-origin'); header('X-Frame-Options: DENY');
        header("Content-Security-Policy: frame-ancestors 'none'; form-action 'self'");
        try {
            if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') throw new RuntimeException('POST required.');
            $service = new $b->managedClass($ctl); $ticket = $b->managedClass::code($ctl->POST('ticket'));
            if ($ctl->POST('complete') === '1') {
                $csrf = $ctl->POST('csrf'); if (!is_string($csrf)) throw new RuntimeException('Invalid form.');
                $service->consume($ticket, $csrf, function(array $user) use ($ctl, $b) {
                    $b->serviceClass::clearAuth($ctl); unset($_SESSION['mcp_oauth_authorize_return']);
                    $this->login_ok($ctl, $user, (string)$user['login_id'], '', 'managed_master');
                }); return;
            }
            $ctl->assign('managed_form', $service->bridge($ticket));
            $ctl->assign('managed_action', preg_replace('/^http:/', 'https:', $ctl->get_APP_URL('login', 'managed_master')));
            $ctl->assign('managed_window', $ctl->get_windowcode()); $ctl->assign('managed_cookie_path', cookie_path());
            $ctl->display('managed_master.tpl');
        } catch (Throwable $e) { http_response_code(403); echo 'ログイン許可を確認できません。管理アプリからやり直してください。'; }
    }
    public function passkey_start(Controller $ctl) {
        $expected = ManagementCsrf::token($ctl->dirs->datadir); $provided = $ctl->POST('_passkey_start_csrf');
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !is_string($provided) || !hash_equals($expected, $provided)) {
            http_response_code(403); $ctl->stop_res = true; echo 'ログイン画面を開き直してお試しください。'; return;
        }
        $this->logout($ctl); ManagementCsrf::forget($ctl->dirs->datadir);
    }
    public function registration_start(Controller $ctl) {
        header('Cache-Control: no-store'); header('X-Frame-Options: DENY'); header('Referrer-Policy: same-origin');
        $expected = ManagementCsrf::token($ctl->dirs->datadir); $provided = $ctl->POST('_registration_restart_csrf');
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !is_string($provided) || !hash_equals($expected, $provided)) {
            http_response_code(403);
            $ctl->assign('passkey_restart_url', $ctl->get_APP_URL('login', 'registration_start'));
            $ctl->assign('passkey_restart_csrf', $expected); $ctl->assign('passkey_restart_window', $ctl->get_windowcode());
            $ctl->display(__DIR__.'/../../Templates/_passkey_registration_restart.tpl'); return;
        }
        $this->logout($ctl); ManagementCsrf::forget($ctl->dirs->datadir);
    }
    public function logo(Controller $ctl) { $ctl->res_saved_image('login_logo'); }
    public function logo_default(Controller $ctl) { $ctl->res_image('images', 'login_logo.png'); }
    public function logout(Controller $ctl) {
        $this->loginBackend->serviceClass::clearAuth($ctl);
        $ctl->res_redirect($ctl->get_APP_URL('login', 'page'));
    }
    protected function show_login_form(Controller $ctl): void {
        $ctl->assign('flg_login_logo', $ctl->is_saved_file('login_logo'));
        $id = $ctl->decrypt(is_string($_COOKIE['login_id'] ?? null) ? $_COOKIE['login_id'] : '');
        $remember = $_COOKIE[$this->remember_me_cookie_name] ?? '';
        if ($this->loginBackend->remember && ($_COOKIE['login_status'] ?? '') === 'logined' && is_string($remember) && $remember !== '') {
            $rememberId = $this->decode_remember_me_cookie($ctl, $remember);
            if ($rememberId !== '') {
                $user = $this->find_user_by_login_id($rememberId);
                if ($user) { $this->login_ok($ctl, $user, $rememberId, '', 'remember'); return; }
            }
        }
        $ctl->assign('login_id', $id); $ctl->assign('password', '');
        $ctl->reload_area('#form', $ctl->fetch('form.tpl'));
    }
    protected function find_user_by_credentials($loginId, $password) {
        if (!is_string($loginId) || $loginId === '' || strlen($loginId)>255 || !is_string($password) || $password === '' || strlen($password)>4096) return null;
        return $this->loginProcess->authenticate($this->loginCtl, $loginId, $password);
    }
    protected Controller $loginCtl;
    protected function find_user_by_login_id($loginId) {
        $users = $this->ffm_user->select(['login_id','status'], [$loginId,0], true);
        return count($users) === 1 ? array_values($users)[0] : null;
    }
    protected function hash_password($password) { return password_hash((string)$password, PASSWORD_DEFAULT); }
    protected function set_remember_me_cookie(Controller $ctl, $loginId) {
        $data = ['login_id'=>(string)$loginId, 'exp'=>time()+$this->remember_me_ttl,
            'ua'=>hash('sha256', (string)($_SERVER['HTTP_USER_AGENT'] ?? '')), 'epoch'=>(string)$ctl->get_session('passkey_epoch')];
        if ($this->loginBackend->rememberUserId) $data['user_id'] = (int)$ctl->get_session('user_id');
        $token = $ctl->encrypt(json_encode($data, JSON_UNESCAPED_SLASHES));
        $this->loginBackend->serviceClass::cookie($this->remember_me_cookie_name, $token, $data['exp']);
    }
    protected function decode_remember_me_cookie(Controller $ctl, $cookie) {
        $decoded = $ctl->decrypt((string)$cookie); if (!is_string($decoded) || $decoded === '') return '';
        $data = json_decode($decoded, true);
        if (!is_array($data) || (int)($data['exp'] ?? 0) <= time() || !is_string($data['login_id'] ?? null) || $data['login_id'] === ''
            || !is_string($data['ua'] ?? null) || !hash_equals($data['ua'], hash('sha256', (string)($_SERVER['HTTP_USER_AGENT'] ?? '')))) return '';
        $user = $this->find_user_by_login_id($data['login_id']);
        if (!$user || !$this->loginBackend->acceptsPasswordUser($user) || !$this->loginBackend->rememberUserMatches($user, $data)) return '';
        $repo = $this->loginBackend->repository(); $identity = $repo->identity((int)$user['id']);
        if ((int)$identity['password_login_disabled'] === 1 || !is_string($data['epoch'] ?? null) || !hash_equals($identity['epoch'], $data['epoch'])) return '';
        return $data['login_id'];
    }
    private function consume_mcp_oauth_return_url(Controller $ctl): string {
        $url = (string)($_SESSION['mcp_oauth_authorize_return'] ?? ''); unset($_SESSION['mcp_oauth_authorize_return']);
        $expected = $ctl->get_APP_URL('mcp_server', 'authorize');
        if ($url === $expected || strpos($url, $expected.'?') === 0 || strpos($url, $expected.'&') === 0) return $url;
        if ($this->loginBackend->normalizeOAuthReturn) {
            $parts = parse_url($url); $expectedParts = parse_url($expected);
            $host = (string)($parts['host'] ?? '');
            if ($host !== '' && $host === (string)($expectedParts['host'] ?? '')
                && rawurldecode((string)($parts['path'] ?? '')) === rawurldecode((string)($expectedParts['path'] ?? ''))) return $url;
        }
        return '';
    }
    private function defer_login_to_app_guard(Controller $ctl, $user, $loginId, $password): bool {
        if (!isset($ctl->dirs->appdir_user)) return false;
        $file = $ctl->dirs->appdir_user.'/login_two_factor_guard/login_two_factor_guard.php';
        if (!is_file($file)) return false;
        require_once $file;
        if (!class_exists('login_two_factor_guard') || !method_exists('login_two_factor_guard', 'defer_login')) return false;
        return (bool)(new login_two_factor_guard())->defer_login($ctl, $user, (string)$loginId, (string)$password);
    }
}
