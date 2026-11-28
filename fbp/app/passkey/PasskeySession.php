<?php
require_once __DIR__.'/PasskeyService.php';
require_once __DIR__.'/PasskeyAccess.php';
/** Additional revocation check; null preserves all framework authorization rules. */
final class PasskeySession {
    public static function authorize(Controller $ctl) {
        return PasskeyAccess::run(fn()=>self::checkSession($ctl));
    }
    private static function checkSession(Controller $ctl) {
        if (!$ctl->get_session('login')) return null;
        if (in_array($ctl->get_session('passkey_authentication_method'), ['onetimecode','managed_master'], true)
            && (int)$ctl->get_session('onetimecode_session_expires') <= time()) {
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
        // Temporary operator sessions cannot enroll keys; their existing limits still apply.
        if (!in_array($ctl->get_session('passkey_authentication_method'), ['onetimecode','managed_master'], true)
            && !($ctl->get_classname()==='password_reset'
                && in_array($ctl->get_called_function(), ['force_page','force_reset_exe'], true))) {
            $registered=false;
            try {
                $config=PasskeyConfig::load($ctl);
                foreach ($keys->select('parent_id',(int)$user['id'],true) as $key) {
                    if ((int)$key['status']===0 && $key['rp_id']===$config['rp_id']
                        && hash_equals($identity['user_handle'], (string)$key['user_handle'])) {
                        $registered=true;
                        break;
                    }
                }
            } catch (RuntimeException $e) {
                // An unavailable RP configuration must not bypass mandatory enrollment.
            }
            if (!$registered) throw new ManagementPasskeyRegistrationRequired();
        }
        return null;
    }
}
