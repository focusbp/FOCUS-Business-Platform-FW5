<?php
require_once __DIR__.'/../login/OnetimecodeService.php';
require_once __DIR__.'/RecoveryMail.php';

class passkey_recovery_api {
    function __construct(Controller $ctl) {$ctl->set_check_login(false);}
    function send(Controller $ctl): void {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        if (($_SERVER['REQUEST_METHOD']??'')!=='POST') {http_response_code(405);echo '{"ok":false}';exit;}
        if ($ctl->verify_api_request()!==true) exit;
        try {
            $raw=file_get_contents('php://input');
            $digest=$ctl->GET('body_sha256');
            if (!is_string($digest)||strlen($raw)>16384||!hash_equals(hash('sha256',$raw),$digest)) throw new RuntimeException('Invalid signed body.');
            $payload=json_decode($raw,true,8,JSON_THROW_ON_ERROR);
            OnetimecodeService::requireStandardLogin($ctl);
            $result=RecoveryMail::send($ctl,$payload);
            echo json_encode(['ok'=>true]+$result,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
        } catch(Throwable $e) {
            http_response_code(403);
            echo '{"ok":false,"error_code":"passkey_recovery_denied"}';
        }
        exit;
    }
}
