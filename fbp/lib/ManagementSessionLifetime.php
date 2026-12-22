<?php

/** Absolute management login duration, shared by ordinary and delegated logins. */
final class ManagementSessionLifetime {
    public const DEFAULT_SECONDS = 28800;

    public static function seconds(Controller $ctl): int {
        $minutes = (int)($ctl->get_setting()['management_session_minutes'] ?? 0);
        return $minutes > 0 ? $minutes * 60 : self::DEFAULT_SECONDS;
    }
}
