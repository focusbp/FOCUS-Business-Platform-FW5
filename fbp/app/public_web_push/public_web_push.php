<?php

require_once __DIR__.'/../../lib/WebPushSubscriptionAction.php';
final class public_web_push {
    use WebPushSubscriptionAction;
    public function __construct(Controller $ctl) {
        $ctl->set_check_login(false);
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');
    }
    public function manifest(Controller $ctl): void {
        $push = $ctl->web_push();
        $cfg = $push->settings();
        if (!$cfg['pwa']) {
            http_response_code(404);
            exit;
        }
        $icons = [];
        foreach ([192,512] as $size) {
            $url = $cfg['icon'] ? $push->localUrl($cfg['icon']) : $ctl->get_APP_URL('public_web_push', 'icon', ['size' => $size]);
            $icons[] = ['src' => $url,'sizes' => $cfg['icon'] ? 'any' : $size.'x'.$size,'type' => 'image/png'];
            if ($cfg['icon']) {
                break;
            }
        }
        header('Content-Type: application/manifest+json');
        echo json_encode(['id' => $ctl->get_APP_URL(),'name' => $cfg['name'],'short_name' => $cfg['short'],
            'start_url' => $push->localUrl($cfg['start']),'scope' => $ctl->get_APP_URL(),'display' => $cfg['display'],
            'theme_color' => $cfg['color'],'background_color' => '#ffffff','icons' => $icons], JSON_THROW_ON_ERROR);
        exit;
    }
    public function icon(Controller $ctl): void {
        $cfg = $ctl->web_push()->settings();
        if (!$cfg['pwa'] || !extension_loaded('gd')) {
            http_response_code(404);
            exit;
        }
        $size = (int)$ctl->GET('size') === 512 ? 512 : 192;
        $im = imagecreatetruecolor($size, $size);
        imagefill($im, 0, 0, hexdec(substr($cfg['color'], 1)));
        $fg = 0xffffff;
        imagefilledellipse($im, $size / 2, $size * 7 / 16, $size / 2, $size / 2, $fg);
        imagefilledrectangle($im, $size / 4, $size * 7 / 16, $size * 3 / 4, $size * 11 / 16, $fg);
        imagefilledellipse($im, $size / 2, $size * 13 / 16, $size / 8, $size / 8, $fg);
        header('Content-Type: image/png');
        imagepng($im);
        exit;
    }
    public function client(Controller $ctl): void {
        header('Content-Type: application/javascript; charset=utf-8');
        readfile(__DIR__.'/client.js');
        exit;
    }
    public function worker(Controller $ctl): void {
        header('Content-Type: application/javascript; charset=utf-8');
        header('Service-Worker-Allowed: '.parse_url($ctl->get_APP_URL(), PHP_URL_PATH));
        readfile(__DIR__.'/worker.js');
        exit;
    }
    public function clicked(Controller $ctl): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !preg_match('/^[a-f0-9]{48}$/D', (string)$ctl->POST('receipt'))) {
            http_response_code(403);
            exit;
        }
        $ctl->web_push()->clicked((int)$ctl->POST('id'), $ctl->POST('receipt'));
        http_response_code(204);
        exit;
    }
}
