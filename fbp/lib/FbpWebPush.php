<?php

require_once __DIR__.'/ExternalKeys.php';
require_once __DIR__.'/WebPushTransport.php';

/** Application-scoped stores. Completed queue rows double as the delivery journal. */
final class FbpWebPush {
    private const KEY = 'FBP_WEB_PUSH_VAPID';
    private const DEFAULTS = [
        'enabled' => false, 'pwa' => false, 'name' => 'FBP', 'short' => 'FBP',
        'start' => '', 'color' => '#205475', 'icon' => '', 'display' => 'standalone',
    ];
    private string $root;
    private array $lastBatch = [];
    public function __construct(private Controller $ctl) {
        $this->root = $ctl->get_APP_URL();
    }

    private function table(string $name): FFM {
        return $this->ctl->db($name, 'web_push');
    }
    private function keys(): ExternalKeys {
        return new ExternalKeys($this->ctl->db('external_keys', 'external_keys'));
    }
    private static function pack(array $data, int $max = 4096): string {
        $v = base64_encode(json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        if (strlen($v) > $max) {
            throw new InvalidArgumentException('データが長すぎます。');
        }
        return $v;
    }
    private static function unpack(string $data): array {
        return json_decode(base64_decode($data, true), true, 16, JSON_THROW_ON_ERROR);
    }
    public function settings(): array {
        $row = $this->table('settings')->get(1);
        if (!$row) {
            return self::DEFAULTS;
        }
        $cfg = self::unpack($row['config']);
        if ($cfg['root'] !== $this->root) {
            return self::DEFAULTS;
        }
        return $cfg + self::DEFAULTS;
    }
    public function localUrl(string $url): string {
        if (str_starts_with($url, $this->root)) {
            $url = substr($url, strlen($this->root));
        }
        if (strlen($url) > 800 || !preg_match('~^(?:[a-zA-Z0-9_*-]+/)*[a-zA-Z0-9_*.-]*(?:\?[a-zA-Z0-9_=.%-]+(?:&[a-zA-Z0-9_=.%-]+)*)?$~D', $url)
            || str_contains($url, '..')) {
            throw new InvalidArgumentException('同じアプリ内のページを指定してください。');
        }
        return $this->root.$url;
    }
    public function configure(array $data): void {
        $cfg = array_intersect_key($data, self::DEFAULTS) + self::DEFAULTS;
        foreach (['enabled','pwa'] as $f) {
            $cfg[$f] = !empty($cfg[$f]);
        }
        foreach (['start','icon','short','name','color','display'] as $f) {
            if (!is_string($cfg[$f])) {
                throw new InvalidArgumentException('入力形式が不正です。');
            }
            $cfg[$f] = trim($cfg[$f]);
        }
        if (!$cfg['name'] || !$cfg['short'] || mb_strlen($cfg['name']) > 64 || mb_strlen($cfg['short']) > 24
            || !preg_match('/^#[a-f0-9]{6}$/iD', $cfg['color']) || !in_array($cfg['display'], ['standalone','fullscreen'], true)) {
            throw new InvalidArgumentException('アプリ名・表示名・色・表示方法を確認してください。');
        }
        if (($cfg['enabled'] || $cfg['pwa']) && !str_starts_with($this->root, 'https://')) {
            throw new InvalidArgumentException('HTTPSが必要です。');
        }
        foreach (['start','icon'] as $f) {
            $this->localUrl($cfg[$f]);
        }
        $cfg['root'] = $this->root;
        $row = ['id' => 1,'config' => self::pack($cfg)];
        $keys = $this->keys();
        $db = $this->table('settings');
        $current = $db->get(1);
        if ($current && self::unpack($current['config'])['root'] !== $this->root) {
            throw new RuntimeException('アプリのURLが一致しません。');
        }
        if ($cfg['enabled']) {
            WebPushTransport::load();
            if ($keys->get(self::KEY) === null) {
                if ($current && !empty(self::unpack($current['config'])['publicKey'])) {
                    throw new RuntimeException('VAPID鍵を復旧してください。');
                }
                $pair = Minishlink\WebPush\VAPID::createVapidKeys();
                $keys->save(0, self::KEY, 'Web Push VAPID', json_encode($pair, JSON_THROW_ON_ERROR));
            }
            $pair = $this->pair();
            $prior = $current ? (self::unpack($current['config'])['publicKey'] ?? '') : '';
            if ($prior && $prior !== $pair['publicKey']) {
                throw new RuntimeException('VAPID key mismatch');
            }
            $cfg['publicKey'] = $pair['publicKey'];
        } elseif ($current) {
            $cfg['publicKey'] = self::unpack($current['config'])['publicKey'] ?? '';
        }
        $row['config'] = self::pack($cfg);
        if ($current) {
            $db->update($row);
        } else {
            $db->insert($row);
        }
    }
    private function pair(): array {
        $pair = json_decode($this->ctl->require_external_key(self::KEY), true, 4, JSON_THROW_ON_ERROR);
        if (empty($pair['publicKey']) || empty($pair['privateKey'])) {
            throw new RuntimeException('Invalid VAPID keys');
        }
        return $pair;
    }
    public static function owner(string $type, string $id): string {
        if (!preg_match('/^[a-z][a-z0-9_]{0,39}$/D', $type) || !preg_match('/^[a-zA-Z0-9_-]{1,96}$/D', $id)) {
            throw new InvalidArgumentException('通知先が不正です。');
        }
        return $type.':'.$id;
    }
    public function register(string $owner, array $sub, string $device): int {
        $db = $this->table('subscriptions');
        if (!$this->settings()['enabled']) {
            throw new DomainException('通知が無効です。');
        }
        $sub = WebPushTransport::validate($sub);
        $fingerprint = hash('sha256', $sub['endpoint']);
        $count = 0;
        foreach ($db->getall() as $old) {
            if (!$old['enabled']) {
                continue;
            }
            if ($old['owner'] === $owner) {
                $count++;
            }
            if ($old['fingerprint'] !== $fingerprint) {
                continue;
            }
            if ($old['owner'] !== $owner || self::unpack($old['subscription']) !== $sub) {
                throw new DomainException('登録済みの端末です。');
            }
            $old['seen'] = time();
            $db->update($old);
            return (int)$old['id'];
        }
        if ($count >= 20) {
            throw new DomainException('端末の登録上限です。');
        }
        $row = ['owner' => $owner,'fingerprint' => $fingerprint,'subscription' => self::pack($sub),
            'device' => base64_encode(mb_strcut($device, 0, 160)),'registered' => time(),'seen' => time(),'enabled' => 1];
        return (int)$db->insert($row);
    }
    public function devices(): array {
        $out = [];
        foreach ($this->table('subscriptions')->getall() as $r) {
            if (!$r['enabled']) {
                continue;
            }
            $out[] = ['id' => $r['id'],'owner' => $r['owner'],'device' => base64_decode($r['device']),'seen' => date('Y-m-d H:i', $r['seen'])];
        }
        return $out;
    }
    public function is_registered(string $type, string $id): bool {
        return in_array(self::owner($type, $id), array_column($this->devices(), 'owner'), true);
    }
    public function unregister_all(string $type, string $id): int {
        $owner = self::owner($type, $id);
        $this->table('subscriptions');
        // Even a page which has never subscribed must lose its binding.
        $this->bindingVersion($owner, true);
        $n = 0;
        foreach ($this->devices() as $d) {
            if ($d['owner'] === $owner) {
                $n += (int)$this->disableDevice($d['id']);
            }
        }
        return $n;
    }
    public function revoke(int $id): bool {
        return $this->disableDevice($id, true);
    }
    private function disableDevice(int $id, bool $admin = false): bool {
        if ($admin) {
            $this->table('binding_versions');
        }
        $db = $this->table('subscriptions');
        $r = $db->get($id);
        if (!$r || !$r['enabled']) {
            return false;
        }
        if ($admin) {
            $this->bindingVersion($r['owner'], true);
        }
        $r['enabled'] = 0;
        $r['subscription'] = '';
        $db->update($r);
        return true;
    }
    public function lookup(string $owner, string $endpoint, bool $remove = false): bool {
        foreach ($this->table('subscriptions')->getall() as $d) {
            if ($d['enabled'] && $d['owner'] === $owner && hash_equals($d['fingerprint'], hash('sha256', $endpoint))) {
                return !$remove || $this->disableDevice($d['id']);
            }
        }
        return false;
    }

    public function send(string $type, string $id, array $message): int {
        return $this->send_many($type, [$id], $message);
    }
    public function schedule(string $type, string $id, array $message): int {
        if (empty($message['send_at'])) {
            throw new InvalidArgumentException('送信日時が必要です。');
        }
        return $this->send($type, $id, $message);
    }
    public function send_many(string $type, array $ids, array $message): int {
        $this->lastBatch = [];
        $owners = [];
        foreach ($ids as $id) {
            $owners[self::owner($type, $id)] = true;
        }
        $due = $message['send_at'] ?? time();
        if (is_string($due)) {
            $due = strtotime($due);
        }
        $ttl = (int)($message['ttl'] ?? 86400);
        if (!is_int($due) || $due < 1 || $ttl < 1 || $ttl > 2419200 || empty(trim($message['title'] ?? ''))) {
            throw new InvalidArgumentException('タイトル・日時・有効期間を確認してください。');
        }
        $payload = self::pack(['title' => (string)$message['title'],'body' => (string)($message['body'] ?? ''),
            'url' => $this->localUrl($message['url'] ?? '')], 3200);
        $queue = $this->table('queue');
        $this->table('subscriptions');
        if (!$this->settings()['enabled']) {
            throw new DomainException('通知が無効です。');
        }
        $key = $message['key'] ?? bin2hex(random_bytes(16));
        $seen = array_flip(array_column($queue->getall(), 'dedup'));
        $count = 0;
        foreach ($this->devices() as $d) {
            if (!isset($owners[$d['owner']])) {
                continue;
            }
            $hash = hash('sha256', $d['id'].'/'.$key);
            if (isset($seen[$hash])) {
                continue;
            }
            $row = ['owner' => $d['owner'],'device_id' => $d['id'],'dedup' => $hash,'payload' => $payload,
                'due' => $due,'expires' => $due + $ttl,'attempt' => 0,'state' => 'pending','lease' => 0,'code' => 0,
                'updated' => time(),'clicked' => 0,'receipt' => bin2hex(random_bytes(24))];
            $this->lastBatch[] = (int)$queue->insert($row);
            $count++;
        }
        return $count;
    }
    public function history(): array {
        $rows = [];
        foreach ($this->table('queue')->getall('id', SORT_DESC) as $r) {
            $rows[] = ['id' => $r['id'],'owner' => $r['owner'],'device' => $r['device_id'],'state' => $r['state'],
                'attempt' => $r['attempt'],'code' => $r['code'],'due' => date('Y-m-d H:i', $r['due']),
                'clicked' => $r['clicked'] ? date('Y-m-d H:i', $r['clicked']) : '—'];
        }
        return $rows;
    }
    public function clicked(int $id, string $receipt): void {
        $q = $this->table('queue');
        $row = $q->get($id);
        if ($row && !$row['clicked'] && $receipt !== '' && hash_equals($row['receipt'], $receipt)) {
            $row['clicked'] = time();
            $q->update($row);
        }
    }
    public function cancel(int $id): void {
        $q = $this->table('queue');
        $r = $q->get($id);
        if ($r && $r['state'] === 'pending') {
            $this->finish($q, $r, 'cancelled');
        }
    }
    private function finish(FFM $q, array $r, string $state): void {
        $r['state'] = $state;
        $r['updated'] = time();
        $r['payload'] = '';
        $q->update($r);
    }

    /** Only for a dedicated worker. Never hold FFM locks across network I/O. */
    public function drain(int $limit = 50, ?WebPushTransport $transport = null, bool $lastOnly = false): int {
        $transport ??= new WebPushTransport();
        $processed = 0;
        $q = $this->table('queue');
        $ids = [];
        foreach ($q->getall('due', SORT_ASC) as $r) {
            if ($lastOnly && !in_array((int)$r['id'], $this->lastBatch, true)) {
                continue;
            }
            if (in_array($r['state'], ['pending','sending'], true)) {
                if ($r['due'] <= time() && $r['lease'] <= time() && count($ids) < $limit) {
                    $ids[] = $r['id'];
                }
            } elseif ($r['updated'] < time() - 30 * 86400) {
                $q->delete($r['id']);
            }
        }
        foreach ($ids as $id) {
            $this->keys();
            $q = $this->table('queue');
            $s = $this->table('subscriptions');
            $cfg = $this->settings();
            if (!$cfg['enabled']) {
                break;
            }
            $r = $q->get($id);
            if (!$r || $r['due'] > time() || $r['lease'] > time()) {
                continue;
            }
            // A worker lost after dispatch cannot safely repeat an unknown outcome.
            if ($r['state'] === 'sending') {
                $this->finish($q, $r, 'unknown');
                continue;
            }
            if ($r['state'] !== 'pending') {
                continue;
            }
            $device = $s->get($r['device_id']);
            if (!$device || !$device['enabled'] || $device['owner'] !== $r['owner']) {
                $this->finish($q, $r, 'cancelled');
                continue;
            }
            $ttl = $r['expires'] - time();
            if ($ttl < 1) {
                $this->finish($q, $r, 'expired');
                continue;
            }
            $auth = $this->pair();
            if ($cfg['publicKey'] !== $auth['publicKey']) {
                throw new RuntimeException('VAPID key mismatch');
            }
            $auth['subject'] = $this->root;
            $data = self::unpack($r['payload']) + ['id' => $id,'receipt' => $r['receipt']];
            $sub = self::unpack($device['subscription']);
            $r['state'] = 'sending';
            $r['lease'] = time() + 120;
            $r['attempt']++;
            $q->update($r);
            $this->ctl->close_all_db();
            try {
                $code = $transport->deliver($sub, $data, $auth, $ttl);
            } catch (Throwable $e) {
                $code = 0;
            }
            $processed++;
            $q = $this->table('queue');
            $this->table('subscriptions');
            $r = $q->get($id);
            if (!$r || $r['state'] !== 'sending') {
                continue;
            }
            $r['code'] = $code;
            $r['lease'] = 0;
            if ($code >= 200 && $code < 300) {
                $this->finish($q, $r, 'accepted');
            } elseif ($code === 410 || $code === 404) {
                $this->disableDevice($r['device_id']);
                $this->finish($q, $r, 'invalid');
            } elseif (($code === 0 || $code === 429 || $code >= 500) && $r['attempt'] < 4) {
                $r['due'] = time() + [1 => 60,2 => 300,3 => 1800][$r['attempt']];
                $r['state'] = 'pending';
                $r['updated'] = time();
                $q->update($r);
            } else {
                $this->finish($q, $r, 'failed');
            }
        }
        return $processed;
    }

    /** Called by trusted PHP only, after the application verifies the visitor. */
    private function bindingVersion(string $owner, bool $rotate = false): string {
        $db = $this->table('binding_versions');
        foreach ($db->getall() as $row) {
            if ($row['owner'] === $owner) {
                if ($rotate) {
                    $row['version'] = bin2hex(random_bytes(32));
                    $db->update($row);
                }
                return $row['version'];
            }
        }
        if (!$rotate) {
            return 'initial';
        }
        $row = ['owner' => $owner, 'version' => bin2hex(random_bytes(32))];
        $db->insert($row);
        return $row['version'];
    }
    public function subscriptionIdentity(bool $management): string {
        // Open all stores before the final check. FFM may reorder locks on open.
        $this->table('settings');
        $this->table('subscriptions');
        return $this->identity($management);
    }
    public function bind(string $type, string $id): void {
        if ($type === 'user') {
            throw new InvalidArgumentException('Reserved owner');
        }
        $owner = self::owner($type, $id);
        $version = $this->bindingVersion($owner);
        if ($this->ctl->get_session('push_binding') !== $owner ||
            $this->ctl->get_session('push_version') !== $version) {
            $this->ctl->set_session('push_token', null);
        }
        $this->ctl->set_session('push_binding', $owner);
        $this->ctl->set_session('push_version', $version);
    }
    public function unbind(): void {
        $this->ctl->set_session('push_binding', null);
        $this->ctl->set_session('push_version', null);
        $this->ctl->set_session('push_token', null);
    }
    public function identity(bool $management): string {
        if (!$management) {
            $owner = (string)$this->ctl->get_session('push_binding');
            if ($owner !== '' && $this->ctl->get_session('push_version') !== $this->bindingVersion($owner)) {
                $this->unbind();
                return '';
            }
            return $owner;
        }
        if ($this->ctl->get_dsp_channel() !== 'admin') {
            return '';
        }
        return $this->ctl->verify_management_session() ? self::owner('user', $this->ctl->get_login_user_id()) : '';
    }
    public function button(bool $management = false): string {
        $cfg = $this->settings();
        if (!$cfg['enabled'] && !$cfg['pwa']) {
            return '';
        }
        $owner = $cfg['enabled'] ? $this->identity($management) : '';
        $html = '';
        $route = fn ($name) => $this->ctl->get_APP_URL('public_web_push', $name);
        if ($cfg['pwa']) {
            $html = '<link rel="manifest" crossorigin="use-credentials" href="'.htmlspecialchars($route('manifest')).'">'
                .'<link rel="apple-touch-icon" href="'.htmlspecialchars($cfg['icon'] ? $this->localUrl($cfg['icon']) : $route('icon')).'">';
        }
        if (!$owner) {
            return $html;
        }
        $token = $this->ctl->get_session('push_token') ?: bin2hex(random_bytes(32));
        $this->ctl->set_session('push_token', $token);
        $config = ['scope' => $this->root,'worker' => $route('worker'),'api' => $management ? $this->ctl->get_APP_URL('web_push_account', 'subscription') : $route('subscription'),
            'adminCsrf' => $management ? ManagementCsrf::token($this->ctl->dirs->datadir) : '','key' => $cfg['publicKey'],
            'window' => $this->ctl->get_windowcode(),'management' => (int)$management,'csrf' => hash_hmac('sha256',$owner,$token)];
        return $html.'<button type="button" disabled data-fbp-push="'.htmlspecialchars(json_encode($config),ENT_QUOTES).'">通知を確認中…</button>'
            .'<script src="'.htmlspecialchars($route('client')).'"></script>';
    }
}
