<?php
/** Bounded diagnostic metadata only. Client reports are not authentication evidence. */
final class PasskeyDiagnostics {
    private const ACTIONS = ['login_start','login_options','login_verify','register_options','register_verify','recovery_register_options','recovery_register_verify','transfer_register_options','transfer_register_verify','mail_register_options','mail_register_verify','confirm_options','confirm_verify'];
    public static function id($value): ?string {
        return is_string($value) && preg_match('/\A[a-f0-9]{24}\z/D', $value) ? $value : null;
    }
    public static function server($ctl, string $action, float $started, bool $checked, ?Throwable $error = null): void {
        if (!in_array($action, self::ACTIONS, true)) return;
        $id = self::id($ctl->POST('diagnostic_id'));
        if ($id === null) return; // Older clients retain their existing logging.
        $stage = !$checked ? 'request_check' : (str_ends_with($action, '_verify') ? 'verify' : 'prepare');
        self::write(['source'=>'server','id'=>$id,'action'=>$action,'stage'=>$stage,
            'elapsed_ms'=>min(600000, max(0, (int)round((microtime(true)-$started)*1000))),
            'result'=>$error === null ? 'success' : 'failure',
            'exception'=>$error === null ? 'none' : ($error instanceof \lbuchs\WebAuthn\WebAuthnException ? 'WebAuthnException' : ($error instanceof RuntimeException ? 'RuntimeException' : 'OtherError'))]);
    }
    public static function client($raw): void {
        if (!is_string($raw) || strlen($raw)>2048) throw new RuntimeException('診断情報の形式を確認してください。');
        $data=json_decode($raw,true);
        if (!is_array($data) || self::id($data['id']??null)===null) throw new RuntimeException('診断情報の形式を確認してください。');
        $out=['source'=>'client','id'=>$data['id']];
        foreach ([
            'operation'=>['login','register','confirm'],
            'stage'=>['preflight','prepare','browser','verify'],
            'exception'=>['NotAllowedError','AbortError','SecurityError','InvalidStateError','NotSupportedError','TypeError','NetworkError','NetworkTimeout','ResponseError','ServerError','UnsupportedError','UnknownError'],
            'visibility'=>['visible','hidden','unknown'],
        ] as $field=>$allowed) {
            if (!is_string($data[$field]??null) || !in_array($data[$field],$allowed,true)) throw new RuntimeException('診断情報の形式を確認してください。');
            $out[$field]=$data[$field];
        }
        foreach (['elapsed_ms','stage_ms'] as $field) {
            if (!is_int($data[$field]??null) || $data[$field]<0 || $data[$field]>600000) throw new RuntimeException('診断情報の形式を確認してください。');
            $out[$field]=$data[$field];
        }
        foreach (['focused','focus_lost','user_activation','secure_context','webauthn_available'] as $field) {
            if (!is_bool($data[$field]??null)) throw new RuntimeException('診断情報の形式を確認してください。');
            $out[$field]=$data[$field];
        }
        // Never store arbitrary extra fields, exception messages, URLs, user agents or credential payloads.
        $out['authentication_ui']='unknown';
        self::write($out);
    }
    private static function write(array $data): void {
        error_log('passkey_diagnostic '.json_encode($data,JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR));
    }
}
