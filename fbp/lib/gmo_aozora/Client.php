<?php
namespace gmo_aozora;
require_once __DIR__.'/Http.php';
require_once __DIR__.'/Configuration.php';
require_once __DIR__.'/SecretStorage.php';

/** One corporate bank connection per application. No MCP or automatic POST retries. */
final class Client {
    // Bank-confirmed lifetime. Keep the initial grant's deadline on refresh,
    // even if a replacement token is returned; only reauthorization resets it.
    private const REFRESH_LIFETIME = 7776000;
    private $settings;
    private $connection;
    private $requests;
    private bool $sandbox;
    private Http $http;
    public function __construct(private \Controller $ctl, ?Http $http = null) {
        $this->sandbox = (bool)$ctl->testserver();
        $this->http = $http ?? new Http();
        // Open every participating DB before reading: FFM may reorder its locks.
        $this->settings = $ctl->db('setting', 'setting');
        $this->connection = $ctl->db('connection', 'gmo_aozora');
        $this->requests = $ctl->db('requests', 'gmo_aozora');
        $this->connection->set_strict_field_length(true);
        $this->requests->set_strict_field_length(true);
    }
    public function is_sunabar(): bool { return $this->sandbox; }
    public function get_redirect_uri(): string { return $this->ctl->get_APP_URL('gmo_aozora', 'callback'); }
    private function config(): array {
        if ($this->sandbox !== (bool)$this->ctl->testserver()) throw new ApiException('environment_changed');
        $s = Configuration::validate(SecretStorage::readSettings($this->ctl, $this->settings->get(1) ?: []));
        return [
            'client_id' => $s['gmo_aozora_client_id'] ?? '',
            'client_secret' => $s['gmo_aozora_client_secret'] ?? '',
            'auth_method' => ($s['gmo_aozora_auth_method'] ?? '') ?: 'client_secret_basic',
            'scope' => Configuration::scope(($s['gmo_aozora_scope'] ?? '') ?: 'private:account private:transfer'),
            'sunabar_token' => $s['gmo_aozora_sunabar_access_token'] ?? '',
        ];
    }
    public function configuration_fingerprint(): string {
        $c = $this->config();
        $identity = $this->sandbox ? ['sunabar', $c['sunabar_token']] : ['production', $c['client_id'], $c['client_secret'], $c['auth_method'], $c['scope'], $this->get_redirect_uri()];
        return hash('sha256', json_encode($identity, JSON_THROW_ON_ERROR));
    }
    private function production_config(): array {
        $c = $this->config();
        if ($this->sandbox) throw new ApiException('oauth_unavailable_in_sunabar');
        if ($c['client_id'] === '' || $c['client_secret'] === '') throw new ApiException('client_not_configured');
        if (!str_starts_with($this->get_redirect_uri(), 'https://')) throw new ApiException('https_redirect_required');
        return $c;
    }
    public function get_authorization_url(string $state): string {
        $c = $this->production_config();
        if (!preg_match('/^[a-f0-9]{64}$/D', $state)) throw new \InvalidArgumentException('Invalid OAuth state');
        return 'https://api.gmo-aozora.com/ganb/api/auth/v1/authorization?'.http_build_query([
            'response_type' => 'code', 'client_id' => $c['client_id'], 'redirect_uri' => $this->get_redirect_uri(),
            'scope' => $c['scope'], 'state' => $state,
        ], '', '&', PHP_QUERY_RFC3986);
    }
    public function exchange_authorization_code(string $code): void {
        $this->production_config();
        self::text($code, 128, 'authorization_code');
        $requestedAt = time();
        $this->save_tokens($this->token_request(['grant_type' => 'authorization_code', 'code' => $code, 'redirect_uri' => $this->get_redirect_uri()]), $requestedAt, $requestedAt + self::REFRESH_LIFETIME);
    }
    public function disconnect(): void {
        if ($this->sandbox) throw new ApiException('oauth_unavailable_in_sunabar');
        $row = $this->connection->get(1);
        if ($row) $this->connection->update(['id' => $row['id'], 'config_hash' => '', 'access_token' => '', 'refresh_token' => '', 'expires_at' => 0, 'refresh_expires_at' => 0, 'scope' => '']);
        $this->connection->sync_writes();
    }
    /** No network calls/decryption: overwrite expired token bytes in the live DB. */
    public function cleanup_expired(): array {
        $result = ['access_deleted'=>0,'refresh_deleted'=>0,'refresh_expiry_known'=>false];
        if ($this->sandbox) return $result;
        $result['refresh_expiry_known'] = true;
        $row = $this->connection->get(1);
        if (!$row) return $result;
        $hasAccess = (string)($row['access_token'] ?? '') !== '';
        $hasRefresh = (string)($row['refresh_token'] ?? '') !== '';
        $now = time();
        $refreshExpiry = (int)($row['refresh_expires_at'] ?? 0);
        if ($hasRefresh && ($refreshExpiry <= 0 || $refreshExpiry <= $now)) {
            // Unknown legacy deadlines must not acquire a new 90-day lifetime.
            $this->disconnect();
            $result['access_deleted'] = (int)$hasAccess;
            $result['refresh_deleted'] = 1;
            return $result;
        }
        $expiry = (int)($row['expires_at'] ?? 0);
        if ($hasAccess && ($expiry <= 0 || $expiry <= $now)) {
            // FFM delete() is a tombstone; update() rewrites the fixed-length record instead.
            $this->connection->update(['id'=>$row['id'],'access_token'=>'']);
            $this->connection->sync_writes();
            $result['access_deleted'] = 1;
        }
        return $result;
    }
    public function connection_status(): array {
        $c = $this->config();
        if ($this->sandbox) return ['environment' => 'sunabar', 'connected' => $c['sunabar_token'] !== '', 'expires_at' => 0];
        $this->cleanup_expired();
        $row = $this->connection->get(1) ?: [];
        return ['environment' => 'production', 'connected' => !empty($row['refresh_token']) && hash_equals($this->configuration_fingerprint(), (string)($row['config_hash'] ?? '')), 'expires_at' => (int)($row['expires_at'] ?? 0)];
    }
    private function token_request(array $form): array {
        $c = $this->production_config();
        $headers = ['Content-Type: application/x-www-form-urlencoded', 'Accept: application/json'];
        if ($c['auth_method'] === 'client_secret_basic') $headers[] = 'Authorization: Basic '.base64_encode(urlencode($c['client_id']).':'.urlencode($c['client_secret']));
        else $form += ['client_id' => $c['client_id'], 'client_secret' => $c['client_secret']];
        return $this->decode($this->http->request('POST', 'https://api.gmo-aozora.com/ganb/api/auth/v1/token', $headers, http_build_query($form, '', '&', PHP_QUERY_RFC3986)), true);
    }
    private function save_tokens(array $tokens, int $requestedAt, int $refreshExpiresAt): void {
        foreach (['access_token', 'refresh_token'] as $key) self::text($tokens[$key] ?? null, 128, 'token_response');
        if (!isset($tokens['expires_in']) || !ctype_digit((string)$tokens['expires_in']) || (int)$tokens['expires_in'] < 1 || (int)$tokens['expires_in'] > 315360000) throw new ApiException('invalid_token_expiry');
        if (($tokens['token_type'] ?? '') !== 'Bearer') throw new ApiException('invalid_token_type');
        $scope = Configuration::scope((string)($tokens['scope'] ?? ''));
        $old = $this->connection->get(1);
        $store = new SecretStorage($this->ctl);
        // The request start is a conservative issuance bound, avoiding response latency.
        if ($refreshExpiresAt <= time()) {
            $this->disconnect();
            throw new ApiException('authorization_required');
        }
        $row = ['config_hash' => $this->configuration_fingerprint(), 'access_token' => $store->seal($tokens['access_token'],'connection:access_token'), 'refresh_token' => $store->seal($tokens['refresh_token'],'connection:refresh_token'), 'expires_at' => $requestedAt + (int)$tokens['expires_in'], 'refresh_expires_at' => $refreshExpiresAt, 'scope' => $scope];
        if ($old) $this->connection->update(['id' => $old['id']] + $row);
        else $this->connection->insert($row);
        $this->connection->sync_writes();
    }
    private function access_token(string $capability): string {
        $c = $this->config();
        if ($this->sandbox) {
            self::text($c['sunabar_token'], 128, 'sunabar_token_missing');
            return $c['sunabar_token'];
        }
        $this->production_config();
        $this->cleanup_expired();
        $row = $this->connection->get(1) ?: [];
        if (empty($row['refresh_token']) || !hash_equals($this->configuration_fingerprint(), (string)($row['config_hash'] ?? ''))) throw new ApiException('authorization_required');
        if ((int)($row['expires_at'] ?? 0) <= time() + 60) {
            $store = new SecretStorage($this->ctl);
            $requestedAt = time();
            try {
                $tokens = $this->token_request(['grant_type' => 'refresh_token', 'refresh_token' => $store->open($row['refresh_token'],'connection:refresh_token')]);
            } catch (ApiException $e) {
                // Only an explicit rejection of this refresh grant proves it cannot be used.
                if ($e->httpStatus === 400 && $e->errorCode === 'invalid_grant' && !$e->outcomeUnknown) $this->disconnect();
                throw $e;
            }
            $this->save_tokens($tokens, $requestedAt, (int)$row['refresh_expires_at']);
            $row = $this->connection->get(1);
        }
        $scopes = explode(' ', (string)$row['scope']);
        if (!in_array('private:'.$capability, $scopes, true) && !in_array('corp:'.$capability, $scopes, true)) throw new ApiException('scope_not_authorized');
        return (new SecretStorage($this->ctl))->open((string)$row['access_token'],'connection:access_token');
    }
    /** Explicit offline migration/rotation; never exposed as a Web operation. */
    public function migrate_storage(): array {
        if (PHP_SAPI !== 'cli') throw new ApiException('cli_required');
        $store = new SecretStorage($this->ctl);
        $settings = $this->settings->get(1) ?: [];$connection = $this->connection->get(1) ?: [];
        $s = [];$c = [];
        // Compute and authenticate everything before writing either record.
        foreach (['gmo_aozora_client_secret','gmo_aozora_sunabar_access_token'] as $field) {
            $v = (string)($settings[$field] ?? '');
            if ($v !== '') $s[$field] = $store->seal(SecretStorage::encrypted($v) ? $store->open($v,'setting:'.$field) : $v,'setting:'.$field);
        }
        foreach (['access_token','refresh_token'] as $field) {
            $v = (string)($connection[$field] ?? '');
            if ($v !== '') $c[$field] = $store->seal(SecretStorage::encrypted($v) ? $store->open($v,'connection:'.$field) : $v,'connection:'.$field);
        }
        if ($s) $this->settings->update(['id'=>$settings['id']]+$s);
        if ($c) $this->connection->update(['id'=>$connection['id']]+$c);
        $this->settings->sync_writes();$this->connection->sync_writes();
        return ['settings_fields'=>count($s),'connection_fields'=>count($c),'encrypted'=>true];
    }
    public function storage_status(): array {
        if (PHP_SAPI !== 'cli') throw new ApiException('cli_required');
        $store = new SecretStorage($this->ctl);
        $settings = $this->settings->get(1) ?: [];$connection = $this->connection->get(1) ?: [];
        $count = 0;
        foreach (['gmo_aozora_client_secret','gmo_aozora_sunabar_access_token'] as $field) {
            if ((string)($settings[$field] ?? '') !== '') {$store->open($settings[$field], 'setting:'.$field);$count++;}
        }
        foreach (['access_token','refresh_token'] as $field) {
            if ((string)($connection[$field] ?? '') !== '') {$store->open($connection[$field], 'connection:'.$field);$count++;}
        }
        $probe = 'bank-storage-self-check';
        if (!hash_equals($probe, $store->open($store->seal($probe,'self-check'),'self-check'))) throw new ApiException('bank_secret_storage_unavailable');
        return ['key_available'=>true,'authenticated_fields'=>$count,'encrypted'=>true,'environment'=>$this->sandbox?'test':'production'];
    }
    private function api(string $method, string $path, array $data, string $capability, ?string $key = null): array {
        $token = $this->access_token($capability);
        $url = ($this->sandbox ? 'https://api.sunabar.gmo-aozora.com/corporation/v1' : 'https://api.gmo-aozora.com/ganb/api/corporation/v1').$path;
        $headers = ['Accept: application/json', 'Content-Type: application/json; charset=UTF-8', 'x-access-token: '.$token];
        if ($key !== null) $headers[] = 'Idempotency-Key: '.$key;
        if ($method === 'GET' && $data) $url .= '?'.http_build_query($data, '', '&', PHP_QUERY_RFC3986);
        return $this->decode($this->http->request($method, $url, $headers, $method === 'GET' ? null : json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)), $method === 'POST');
    }
    private function decode(array $response, bool $post): array {
        $status = (int)($response['status'] ?? 0);
        $data = json_decode((string)($response['body'] ?? ''), true);
        if ($status < 200 || $status >= 300) {
            $code = is_array($data) ? ($data['errorCode'] ?? $data['error'] ?? 'http_error') : 'http_error';
            if (!is_string($code) || !preg_match('/^[a-zA-Z0-9_]{1,64}$/D', $code)) $code = 'http_error';
            throw new ApiException($code, $status, $post && ($status >= 500 || $status < 400));
        }
        if (!is_array($data)) throw new ApiException('invalid_json_response', $status, $post);
        return $data;
    }
    public function get_accounts(): array { return $this->api('GET', '/accounts', [], 'account'); }
    public function get_balances(?string $account_id = null): array {
        return $this->api('GET', '/accounts/balances', $account_id === null ? [] : ['accountId' => self::account($account_id)], 'account');
    }
    public function get_transactions(string $account_id, ?string $date_from = null, ?string $date_to = null, ?string $next_item_key = null): array {
        $params = ['accountId' => self::account($account_id)];
        if ($date_from !== null) $params['dateFrom'] = self::date($date_from);
        if ($date_to !== null) $params['dateTo'] = self::date($date_to);
        if ($date_from !== null && $date_to !== null && $date_from > $date_to) throw new \InvalidArgumentException('Invalid date range');
        if ($next_item_key !== null) {
            if (!preg_match('/^[0-9]{1,24}$/D', $next_item_key)) throw new \InvalidArgumentException('Invalid next item key');
            $params['nextItemKey'] = $next_item_key;
        }
        $data = $this->api('GET', '/accounts/transactions', $params, 'account');
        if (array_key_exists('hasNext', $data)) {
            if (!in_array($data['hasNext'], [true, false, 'true', 'false'], true)) throw new ApiException('invalid_pagination');
            $data['hasNext'] = $data['hasNext'] === true || $data['hasNext'] === 'true';
        }
        return $data;
    }
    public function get_transfer_fee(array $request): array { return $this->api('POST', '/transfer/transferfee', self::transfer($request), 'transfer'); }
    public function request_transfer(array $request, string $idempotency_key): array {
        if (!preg_match('/^[A-Za-z0-9_-]{16,128}$/D', $idempotency_key)) throw new \InvalidArgumentException('A persistent unique idempotency key is required (16–128 ASCII characters)');
        $request = self::transfer($request);
        $identity = $this->configuration_fingerprint();
        $hash = hash('sha256', json_encode(self::canonical($request), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
        $rows = $this->requests->select('request_key', $idempotency_key, true);
        if ($rows) {
            $row = reset($rows);
            if (!hash_equals((string)$row['config_hash'], $identity) || !hash_equals((string)$row['payload_hash'], $hash)) throw new ApiException('idempotency_key_conflict');
            if ($row['state'] === 'accepted') return json_decode($row['response'], true, 512, JSON_THROW_ON_ERROR);
            throw new ApiException('transfer_'.$row['state'].'_check_before_resubmitting', 0, $row['state'] !== 'rejected');
        }
        // Verify/refresh before recording a request that might move money.
        $this->access_token('transfer');
        $row = ['request_key' => $idempotency_key, 'config_hash' => $identity, 'payload_hash' => $hash, 'state' => 'unknown', 'created_at' => time(), 'response' => '', 'apply_no' => ''];
        $this->requests->insert($row);
        $this->requests->sync_writes();
        try {
            $result = $this->api('POST', '/transfer/request', $request, 'transfer', $idempotency_key);
            if (!preg_match('/^[0-9]{16}$/D', (string)($result['applyNo'] ?? '')) || !in_array($result['resultCode'] ?? null, ['1', '2'], true)) throw new ApiException('invalid_transfer_response', 0, true);
            $this->requests->update(['id' => $row['id'], 'state' => 'accepted', 'apply_no' => $result['applyNo'], 'response' => json_encode($result, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)]);
            $this->requests->sync_writes();
            return $result;
        } catch (ApiException $e) {
            if (!$e->outcomeUnknown && $e->httpStatus >= 400 && $e->httpStatus < 500) $this->requests->update(['id' => $row['id'], 'state' => 'rejected']);
            throw $e;
        }
    }
    public function get_transfer_request(string $idempotency_key): ?array {
        $rows = $this->requests->select('request_key', $idempotency_key, true);
        if (!$rows) return null;
        $row = reset($rows);
        if (!hash_equals((string)$row['config_hash'], $this->configuration_fingerprint())) throw new ApiException('connection_changed');
        return ['state' => $row['state'], 'applyNo' => $row['apply_no'], 'created_at' => (int)$row['created_at']];
    }
    public function get_transfer_request_result(string $account_id, string $apply_no): array {
        return $this->api('GET', '/transfer/request-result', self::query($account_id, $apply_no), 'transfer');
    }
    public function get_transfer_status(string $account_id, string $apply_no): array {
        return $this->api('GET', '/transfer/status', self::query($account_id, $apply_no) + ['queryKeyClass' => '1'], 'transfer');
    }
    private static function query(string $account, string $apply): array {
        if (!preg_match('/^[0-9]{16}$/D', $apply)) throw new \InvalidArgumentException('Invalid application number');
        return ['accountId' => self::account($account), 'applyNo' => $apply];
    }
    private static function canonical(array $value): array {
        if (!array_is_list($value)) ksort($value);
        foreach ($value as &$item) if (is_array($item)) $item = self::canonical($item);
        return $value;
    }
    private static function text($value, int $max, string $name): string {
        if (!is_string($value) || $value === '' || strlen($value) > $max || preg_match('/[\x00-\x1f\x7f]/', $value)) throw new \InvalidArgumentException('Invalid '.$name);
        return $value;
    }
    private static function account(string $value): string {
        if (!preg_match('/^[A-Za-z0-9]{12,29}$/D', $value)) throw new \InvalidArgumentException('Invalid account ID');
        return $value;
    }
    private static function date(string $value): string {
        $d = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        if (!$d || $d->format('Y-m-d') !== $value) throw new \InvalidArgumentException('Invalid date');
        return $value;
    }
    private static function transfer(array $r): array {
        $allowed = ['accountId', 'remitterName', 'transferDesignatedDate', 'transferDateHolidayCode', 'totalCount', 'totalAmount', 'applyComment', 'transfers'];
        if (array_diff(array_keys($r), $allowed)) throw new \InvalidArgumentException('Unknown transfer field');
        $r['accountId'] = self::account((string)($r['accountId'] ?? ''));
        $r['transferDesignatedDate'] = self::date((string)($r['transferDesignatedDate'] ?? ''));
        if (isset($r['transferDateHolidayCode']) && !in_array($r['transferDateHolidayCode'], ['1', '2', '3'], true)) throw new \InvalidArgumentException('Invalid holiday code');
        foreach (['remitterName' => 48, 'applyComment' => 20] as $name => $max) if (isset($r[$name])) {
            self::text($r[$name], $max * 3, $name);
            if (mb_strlen($r[$name], 'UTF-8') > $max) throw new \InvalidArgumentException('Invalid '.$name);
        }
        if (!isset($r['transfers']) || !is_array($r['transfers']) || !array_is_list($r['transfers']) || count($r['transfers']) < 1 || count($r['transfers']) > 99) throw new \InvalidArgumentException('Expected 1–99 transfers');
        $total = 0;
        foreach ($r['transfers'] as $index => $t) {
            if (!is_array($t) || array_diff(array_keys($t), ['itemId', 'transferAmount', 'ediInfo', 'beneficiaryBankCode', 'beneficiaryBankName', 'beneficiaryBranchCode', 'beneficiaryBranchName', 'accountTypeCode', 'accountNumber', 'beneficiaryName', 'transferRequestKey'])) throw new \InvalidArgumentException('Invalid transfer detail');
            foreach (['transferAmount' => '/^[1-9][0-9]{0,11}$/D', 'beneficiaryBankCode' => '/^[0-9]{4}$/D', 'beneficiaryBranchCode' => '/^[0-9]{3}$/D', 'accountTypeCode' => '/^[1249]$/D', 'accountNumber' => '/^[0-9]{7}$/D'] as $name => $pattern) {
                if (!is_string($t[$name] ?? null) || !preg_match($pattern, $t[$name])) throw new \InvalidArgumentException('Invalid '.$name);
            }
            self::text($t['beneficiaryName'] ?? null, 144, 'beneficiaryName');
            if (mb_strlen($t['beneficiaryName'], 'UTF-8') > 48 || !preg_match('/^[\x20-\x7e\x{FF61}-\x{FF9F}]+$/uD', $t['beneficiaryName'])) throw new \InvalidArgumentException('Invalid beneficiaryName');
            if (isset($t['itemId']) && $t['itemId'] !== (string)($index + 1)) throw new \InvalidArgumentException('Invalid itemId');
            foreach (['ediInfo' => 20, 'beneficiaryBankName' => 30, 'beneficiaryBranchName' => 15, 'transferRequestKey' => 128] as $name => $max) if (isset($t[$name])) {
                self::text($t[$name], $max * 3, $name);
                if (mb_strlen($t[$name], 'UTF-8') > $max) throw new \InvalidArgumentException('Invalid '.$name);
            }
            if (count($r['transfers']) > 1) $r['transfers'][$index]['itemId'] = (string)($index + 1);
            $total += (int)$t['transferAmount'];
        }
        if ($total > 999999999999) throw new \InvalidArgumentException('Transfer total too large');
        if (isset($r['totalCount']) && $r['totalCount'] !== (string)count($r['transfers'])) throw new \InvalidArgumentException('Invalid totalCount');
        if (isset($r['totalAmount']) && $r['totalAmount'] !== (string)$total) throw new \InvalidArgumentException('Invalid totalAmount');
        if (count($r['transfers']) > 1) $r += ['totalCount' => (string)count($r['transfers']), 'totalAmount' => (string)$total];
        return $r;
    }
}
