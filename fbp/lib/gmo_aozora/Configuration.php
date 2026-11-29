<?php
namespace gmo_aozora;

final class Configuration {
    public const FIELDS = [
        'gmo_aozora_client_id' => 128,
        'gmo_aozora_client_secret' => 128,
        'gmo_aozora_auth_method' => 30,
        'gmo_aozora_scope' => 256,
        'gmo_aozora_sunabar_access_token' => 128,
    ];
    public static function validate(array $values): array {
        foreach (self::FIELDS as $field => $limit) {
            if (!array_key_exists($field, $values)) continue;
            if (!is_string($values[$field]) || strlen($values[$field]) > $limit || preg_match('/[\x00-\x1f\x7f]/', $values[$field])) {
                throw new \InvalidArgumentException('GMOあおぞらネット銀行の設定値を確認してください。');
            }
            if ($field !== 'gmo_aozora_client_secret') $values[$field] = trim($values[$field]);
        }
        if (isset($values['gmo_aozora_auth_method']) && !in_array($values['gmo_aozora_auth_method'], ['', 'client_secret_basic', 'client_secret_post'], true)) {
            throw new \InvalidArgumentException('クライアント認証方式を確認してください。');
        }
        if (!empty($values['gmo_aozora_scope'])) self::scope($values['gmo_aozora_scope']);
        return $values;
    }
    public static function scope(string $scope): string {
        $scopes = preg_split('/ +/', trim($scope));
        sort($scopes);
        if (!$scopes || count(array_unique($scopes)) !== count($scopes)) throw new \InvalidArgumentException('銀行APIのスコープを確認してください。');
        $prefix = explode(':', $scopes[0])[0];
        if (!in_array($prefix, ['private', 'corp'], true)) throw new \InvalidArgumentException('銀行APIのスコープを確認してください。');
        foreach ($scopes as $item) if (!in_array($item, [$prefix.':account', $prefix.':transfer'], true)) throw new \InvalidArgumentException('銀行APIのスコープを確認してください。');
        return implode(' ', $scopes);
    }
}
