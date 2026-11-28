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
