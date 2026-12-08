<?php
namespace gmo_aozora;
require_once __DIR__.'/Http.php';

/** Bank-only authenticated encryption. Paths come from trusted server configuration. */
final class SecretStorage {
    public const PREFIX = 'fbp-bank:v1:';
    private const SETTING_FIELDS = ['gmo_aozora_client_secret','gmo_aozora_sunabar_access_token'];
    private array $ring;
    private string $context;

    public function __construct(\Controller $ctl) {
        $path = getenv('FBP_BANK_TOKEN_KEY_FILE') ?: ($_SERVER['FBP_BANK_TOKEN_KEY_FILE'] ?? '');
        $baseDir = $ctl->dirs->basedir ?? null;
        if (!is_string($baseDir) || $baseDir === '') $this->fail();
        $base = realpath($baseDir);
        if (!is_string($path) || $path === '' || $path[0] !== '/' || str_contains($path, "\0") || !$base) $this->fail();
        $real = realpath($path);
        if (!$real || is_link($path) || !is_file($real) || !is_readable($real)
            || $real === $base || str_starts_with($real, $base.'/')) $this->fail();
        $stat = @stat($real);
        // Owner write is for root maintenance; group read is allowed, other access is not.
        if (!$stat || ($stat['mode'] & 0027) !== 0 || $stat['size'] > 16384
            || (function_exists('posix_geteuid') && posix_geteuid() !== 0 && $stat['uid'] === posix_geteuid() && ($stat['mode'] & 0200))) $this->fail();
        $raw = @file_get_contents($real);
        try {$ring = json_decode($raw ?: '', true, 8, JSON_THROW_ON_ERROR);} catch (\Throwable $e) {$this->fail();}
        if (!is_array($ring) || ($ring['version'] ?? null) !== 1 || !is_string($ring['active'] ?? null)
            || !preg_match('/^[A-Za-z0-9_-]{1,32}$/D', $ring['active']) || !is_array($ring['keys'] ?? null)
            || !isset($ring['keys'][$ring['active']]) || count($ring['keys']) > 16) $this->fail();
        foreach ($ring['keys'] as $id => $value) {
            if (!is_string($id) || !preg_match('/^[A-Za-z0-9_-]{1,32}$/D', $id) || !is_string($value)) $this->fail();
            $key = base64_decode($value, true);
            if ($key === false || strlen($key) !== 32) $this->fail();
            $ring['keys'][$id] = $key;
        }
        $this->ring = $ring;
        $this->context = json_encode(['gmo_aozora', basename($base), $ctl->testserver() ? 'test' : 'production'], JSON_THROW_ON_ERROR);
        if (!function_exists('openssl_get_cipher_methods') || !in_array('aes-256-gcm', openssl_get_cipher_methods(), true)) $this->fail();
    }
    private function fail(): never {throw new ApiException('bank_secret_storage_unavailable');}
    private function aad(string $purpose, string $id): string {return json_encode([$this->context,$purpose,'v1',$id],JSON_THROW_ON_ERROR);}
    public static function encrypted(string $value): bool {return str_starts_with($value, self::PREFIX);}
    public function seal(#[\SensitiveParameter] string $value, string $purpose): string {
        if ($value === '') return '';
        if (strlen($value) > 128 || str_starts_with($value, 'fbp-bank:')) $this->fail();
        $id = $this->ring['active'];$iv = random_bytes(12);$tag = '';
        $cipher = openssl_encrypt($value, 'aes-256-gcm', $this->ring['keys'][$id], OPENSSL_RAW_DATA, $iv, $tag, $this->aad($purpose,$id), 16);
        if ($cipher === false || strlen($tag) !== 16) $this->fail();
        return self::PREFIX.$id.':'.base64_encode($iv.$tag.$cipher);
    }
    public function open(string $value, string $purpose): string {
        if ($value === '') return '';
        if (!preg_match('/^fbp-bank:v1:([A-Za-z0-9_-]{1,32}):([A-Za-z0-9+\/=]+)$/D', $value, $m)) $this->fail();
        if (!isset($this->ring['keys'][$m[1]])) $this->fail();
        $packed = base64_decode($m[2], true);
        if ($packed === false || strlen($packed) < 29 || strlen($packed) > 156) $this->fail();
        $plain = openssl_decrypt(substr($packed,28), 'aes-256-gcm', $this->ring['keys'][$m[1]], OPENSSL_RAW_DATA,
            substr($packed,0,12), substr($packed,12,16), $this->aad($purpose,$m[1]));
        if ($plain === false) $this->fail();
        return $plain;
    }
    /** Validate public input before calling; ciphertext input is never accepted here. */
    public static function protectSettings(\Controller $ctl, #[\SensitiveParameter] array $values): array {
        $store = null;
        foreach (self::SETTING_FIELDS as $field) {
            if (!isset($values[$field]) || $values[$field] === '') continue;
            $store ??= new self($ctl);
            $values[$field] = $store->seal($values[$field], 'setting:'.$field);
        }
        return $values;
    }
    public static function readSettings(\Controller $ctl, array $values): array {
        $store = null;
        foreach (self::SETTING_FIELDS as $field) {
            if ((string)($values[$field] ?? '') === '') continue;
            $store ??= new self($ctl);
            $values[$field] = $store->open((string)$values[$field], 'setting:'.$field);
        }
        return $values;
    }
    /** Internal Controller read/modify/write, including sessions created before migration. */
    public static function protectInternalSettings(\Controller $ctl, #[\SensitiveParameter] array $values): array {
        $store = null;
        foreach (self::SETTING_FIELDS as $field) {
            if ((string)($values[$field] ?? '') === '') continue;
            $store ??= new self($ctl);
            if (self::encrypted($values[$field])) $store->open($values[$field], 'setting:'.$field);
            else $values[$field] = $store->seal($values[$field], 'setting:'.$field);
        }
        return $values;
    }
}
