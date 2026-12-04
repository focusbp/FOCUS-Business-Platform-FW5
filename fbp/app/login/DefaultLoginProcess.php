<?php
require_once __DIR__.'/../../interface/LoginProcessInterface.php';
require_once __DIR__.'/LoginBackend.php';

class DefaultLoginProcess implements LoginProcessInterface {
    public function __construct(protected LoginBackend $loginBackend) {}
    public function backend(): LoginBackend { return $this->loginBackend; }
    public function authenticate(Controller $ctl, string $loginId, string $password): ?array {
        $repo = $this->backend()->repository();
        $users = $repo->users->select(['login_id', 'status'], [$loginId, 0], true);
        if (count($users) !== 1) return null;
        $user = array_values($users)[0];
        if (!$this->backend()->acceptsPasswordUser($user) || $repo->passwordLoginDisabled((int)$user['id'])) return null;
        $stored = (string)($user['password'] ?? '');
        if ($stored === '') return null;
        if (password_get_info($stored)['algo'] !== null) return password_verify($password, $stored) ? $user : null;
        if (!hash_equals($stored, $password)) return null;
        $user['password'] = password_hash($password, PASSWORD_DEFAULT);
        $repo->users->update($user);
        return $user;
    }
}

final class LoginProcessLoader {
    public static function load(Controller $ctl, ?string $file = null): LoginProcessInterface {
        $required = $file !== null;
        $file ??= $ctl->dirs->appdir_user.'/_login_plugin/LoginProcess.php';
        if (!is_file($file)) {
            if ($required) throw new RuntimeException('Required login plugin is missing.');
            require_once __DIR__.'/../passkey/PasskeyService.php';
            return new DefaultLoginProcess(new LoginBackend($ctl));
        }
        require_once $file;
        if (!class_exists('AppLoginProcess', false) || !is_subclass_of('AppLoginProcess', LoginProcessInterface::class)
            || realpath((string)(new ReflectionClass('AppLoginProcess'))->getFileName()) !== realpath($file)) {
            throw new RuntimeException('Invalid login plugin.');
        }
        return new AppLoginProcess($ctl);
    }
}
