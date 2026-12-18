<?php

trait WebPushSubscriptionAction {
    public function subscription(Controller $ctl): void {
        header('Content-Type: application/json');
        $raw = $ctl->POST('sub');
        $csrf = $ctl->POST('csrf');
        unset($_POST['sub'],$_POST['csrf']);
        $push = $ctl->web_push();
        $owner = $push->subscriptionIdentity($ctl->get_dsp_channel() === 'admin');
        $token = $ctl->get_session('push_token');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$owner || !$token ||
            !is_string($csrf) || !hash_equals(hash_hmac('sha256', $owner, $token), $csrf)) {
            http_response_code(403);
            exit;
        }
        try {
            if (!is_string($raw) || strlen($raw) > 4096) {
                throw new InvalidArgumentException();
            }
            $sub = json_decode($raw, true, 8, JSON_THROW_ON_ERROR);
            if (!is_string($sub['endpoint'] ?? null)) {
                throw new InvalidArgumentException();
            }
            $registered = match($ctl->POST('action')) {
                'status' => $push->lookup($owner, $sub['endpoint']),
                'remove' => !$push->lookup($owner, $sub['endpoint'], true),
                'register' => $push->register($owner, $sub, (string)$ctl->POST('device')) > 0,
                default => throw new InvalidArgumentException()
            };
            echo json_encode(['registered' => $registered]);
        } catch (InvalidArgumentException|JsonException|TypeError|DomainException $e) {
            http_response_code(400);
            echo '{"error":"subscription"}';
        }
        exit;
    }
}
