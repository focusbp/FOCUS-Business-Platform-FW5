<?php

/** Test-server mail capture only. Never connects to an SMTP server or queues delivery. */
final class TestMailLog {
    public static function validateSetting(array $values): array {
        if (!array_key_exists('smtp_test_mail_log_dir', $values)) return $values;
        $value = $values['smtp_test_mail_log_dir'];
        if (!is_string($value) || strlen($value) > 1024 || preg_match('/[\x00-\x1f\x7f]/', $value)
            || ($value !== '' && (!str_starts_with($value, '/') || trim($value, '/') === ''))) {
            throw new InvalidArgumentException('Test mail log directory must be an absolute filesystem path, or empty.');
        }
        return $values;
    }

    public static function directory(array $setting, string $logDir): string {
        self::validateSetting($setting);
        return rtrim(($setting['smtp_test_mail_log_dir'] ?? '') ?: $logDir.'/mail_log', '/');
    }

    public static function save(string $dir, array $message): string {
        $oldMask = umask(0077);
        $temporary = null;
        try {
            if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) {
                throw new RuntimeException('Cannot create test mail log directory. Mail was not sent.');
            }
            // Protect captures when the app log directory is below a web root.
            $deny = $dir . '/.htaccess';
            if (!is_file($deny)) {
                $handle = @fopen($deny, 'x');
                if ($handle !== false) {
                    try {
                        $rule = "Require all denied\n";
                        if (fwrite($handle, $rule) !== strlen($rule)) throw new RuntimeException('Cannot protect test mail logs.');
                    } finally { fclose($handle); }
                } elseif (!is_file($deny)) {
                    throw new RuntimeException('Cannot protect test mail logs. Mail was not sent.');
                }
            }
            $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
            $record = [
                'schema_version' => 1,
                'status' => 'suppressed_testserver',
                'sent' => false,
                'created_at' => $now->format('Y-m-d\TH:i:s.u\Z'),
            ] + $message;
            $json = json_encode($record, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) . "\n";
            $name = $now->format('Ymd_His_u') . '_' . bin2hex(random_bytes(8)) . '.json';
            $temporary = $dir . '/.' . $name . '.tmp';
            $handle = fopen($temporary, 'x');
            if ($handle === false) throw new RuntimeException('Cannot write test mail log. Mail was not sent.');
            try {
                if (fwrite($handle, $json) !== strlen($json) || !fflush($handle)) {
                    throw new RuntimeException('Incomplete test mail log. Mail was not sent.');
                }
            } finally { fclose($handle); }
            if (!rename($temporary, $dir . '/' . $name)) throw new RuntimeException('Cannot save test mail log. Mail was not sent.');
            $temporary = null;
            return $name;
        } finally {
            if ($temporary !== null && is_file($temporary)) unlink($temporary);
            umask($oldMask);
        }
    }
}
