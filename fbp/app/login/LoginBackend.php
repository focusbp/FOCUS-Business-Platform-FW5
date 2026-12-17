<?php

/** Connection to existing authentication services; user formats remain owned by user. */
class LoginBackend {
    public string $serviceClass = PasskeyService::class;
    public string $configClass = PasskeyConfig::class;
    public string $repositoryClass = PasskeyRepository::class;
    public string $managedClass = 'ManagedMasterLoginService';
    public string $managedFile = __DIR__.'/ManagedMasterLoginService.php';
    public string $expiryKey = 'onetimecode_session_expires';
    /** Legacy plugin metadata only; persistent cookie authentication is no longer supported. */
    public bool $remember = false;
    public bool $rememberUserId = false;
    public bool $registerRemember = false;
    public bool $oauthReturn = true;
    public bool $normalizeOAuthReturn = true;
    public bool $supportReturn = true;
    public bool $passwordLanguages = false;
    public bool $ajaxForm = true;
    public bool $onetimecode = true;
    public bool $validateHostBeforeSession = true;
    public string $passwordDisabledClass = 'login';

    public function __construct(protected Controller $ctl) {}
    public function repository(): object { return new $this->repositoryClass($this->ctl); }
    public function service(): object { return new $this->serviceClass($this->ctl); }
    public function user(object $repo, int $id): ?array {
        $user = $repo->users->get($id);
        return is_array($user) && (int)$user['status'] === 0 ? $user : null;
    }
    public function assertMaster(array $user): void {
        if ((int)$user['type'] !== 0) throw new RuntimeException('Master unavailable.');
    }
    public function startSession(): void { $this->serviceClass::renewSession(); }
    public function acceptsPasswordUser(array $user): bool { return true; }
    public function rememberUserMatches(array $user, array $data): bool {
        return !$this->rememberUserId || (int)$user['id'] === (int)($data['user_id'] ?? 0);
    }
    public function failureMessage(): string { return $this->ctl->t('validation.login.failed'); }
    public function baseUrl(): string { return $this->ctl->get_APP_URL('base', 'page'); }
}
