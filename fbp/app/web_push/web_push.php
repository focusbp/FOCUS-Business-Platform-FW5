<?php

final class web_push {
    public function page(Controller $ctl): void {
        $this->render($ctl, '');
    }

    private function render(Controller $ctl, string $notice): void {
        $push = $ctl->web_push();
        $ctl->assign('push_cfg', $push->settings());
        $devices = $push->devices();
        $ctl->assign('push_devices', $devices);
        $ctl->assign('push_people', count(array_unique(array_column($devices, 'owner'))));
        $jobs = $push->history();
        $ctl->assign('push_pending', array_filter($jobs, fn ($r) => $r['state'] === 'pending'));
        $ctl->assign('push_history', array_slice(array_filter($jobs, fn ($r) => $r['state'] !== 'pending'), 0, 100));
        $ctl->assign('push_notice', $notice);
        $ctl->assign('push_labels', [
            'accepted' => '配信受付','invalid' => '端末失効','cancelled' => '取消','expired' => '期限切れ',
            'failed' => '失敗','sending' => '送信中','unknown' => '結果不明',
        ]);
        $ctl->reload_area('#setting-tab-push', 'index.tpl');
    }
    public function save(Controller $ctl): void {
        try {
            $ctl->web_push()->configure($ctl->POST());
            $notice = '通知とPWAの設定を保存しました。';
        } catch (InvalidArgumentException $e) {
            $notice = $e->getMessage();
        } catch (Throwable $e) {
            $notice = '保存できませんでした。動作環境とVAPID鍵をご確認ください。';
        }
        $this->render($ctl, $notice);
    }
    public function revoke(Controller $ctl): void {
        $ctl->web_push()->revoke((int)$ctl->POST('id'));
        $this->render($ctl, '端末の登録を解除しました。');
    }
    public function cancel(Controller $ctl): void {
        $ctl->web_push()->cancel((int)$ctl->POST('id'));
        $this->render($ctl, '予約一覧を更新しました。');
    }
    public function test(Controller $ctl): void {
        $push = $ctl->web_push();
        if (!$push->settings()['enabled']) {
            $this->render($ctl, 'はじめに通知を有効にしてください。');
            return;
        }
        $count = $push->send('user', $ctl->get_login_user_id(), [
            'title' => 'テスト通知','body' => 'Webプッシュ通知の動作確認です。',
            'url' => $ctl->get_APP_URL('base', 'page'),'ttl' => 300,
        ]);
        if ($count) {
            $push->drain(20, null, true);
        }
        $this->render($ctl, $count ? "テスト通知を{$count}台分登録しました。履歴をご確認ください。" : '先にこの端末を登録してください。');
    }
    public function run(Controller $ctl): void {
        $subject = $ctl->get_dsp_system_subject();
        if (($subject['kind'] ?? '') !== 'cron' || empty($subject['verified'])) {
            $ctl->deny_forbidden_access();
        }
        $ctl->web_push()->drain();
    }
}
