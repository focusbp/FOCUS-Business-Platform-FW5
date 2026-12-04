<?php
/** Server-selected password authentication. Implementations never render or create sessions. */
interface LoginProcessInterface {
    public function authenticate(Controller $ctl, string $loginId, string $password): ?array;
    public function backend(): LoginBackend;
}
