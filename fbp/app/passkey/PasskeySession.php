<?php
require_once __DIR__.'/PasskeyService.php';
require_once __DIR__.'/PasskeyAccess.php';
/** Additional revocation check; null preserves all framework authorization rules. */
final class PasskeySession {
    public static function authorize(Controller $ctl) {
        return PasskeyAccess::run(fn()=>self::checkSession($ctl));
    }
    /** Absolute login lifetime; existing sessions start their transition window on first use. */
    public static function expired(Controller $ctl): bool {
        $setting = $ctl->get_setting();
        $minutes = (int)($setting['management_session_minutes'] ?? 0);
        if ($minutes <= 0) $minutes = 480;
        $started = (int)$ctl->get_session('management_session_started');
        if (!$started) {
            $started = time();
            $ctl->set_session('management_session_started', $started);
        }
        return time() - $started >= $minutes * 60;
    }
    private static function checkSession(Controller $ctl) {
        if (!$ctl->get_session('login')) return null;
        if (in_array($ctl->get_session('passkey_authentication_method'), ['onetimecode','managed_master'], true)
            && (int)$ctl->get_session('onetimecode_session_expires') <= time()) {
            PasskeyService::clearAuth($ctl);
            $ctl->res_redirect($ctl->get_APP_URL('login','page'));
            return false;
        }
        if (self::expired($ctl)) {
            PasskeyService::clearAuth($ctl);
            $ctl->res_redirect($ctl->get_APP_URL('login','page'));
            return false;
        }
        // Open authentication participants before reading so enrollment and epoch
        // checks use the same ordered FFM locks, without business-policy evaluation.
        $users=$ctl->db('user','user');
        $identities=$ctl->db('identity','passkey');
        $keys=$ctl->db('user_passkey','passkey');
        $user=$users->management_session_user();
        $valid=is_array($user) && !empty($user['id']) && (int)$user['status']===0;
        if ($valid) {
            $rows=$identities->select('user_id',(int)$user['id'],true);
            $identity=count($rows)===1 ? array_values($rows)[0] : null;
            $valid=$identity!==null && hash_equals($identity['epoch'],(string)$ctl->get_session('passkey_epoch'));
        }
        if (!$valid) {
            PasskeyService::clearAuth($ctl);
            $ctl->res_redirect($ctl->get_APP_URL('login','page'));
            return false;
        }
        // Enrollment guidance belongs to menu display. Valid authenticated users
        // may load management pages/data; user status and epoch remain mandatory.
        return null;
    }
}
