<?php
/** Shared password entry view; credential verification remains in each application's login::check. */
trait PasswordLoginPage {
    function password_page(Controller $ctl) {
        header('Cache-Control: no-store');
        $ctl->assign('base_template_dir', __DIR__.'/../../Templates');
        $ctl->assign('password_login_action', $ctl->get_APP_URL('login', 'check'));
        $ctl->assign('password_login_back', $ctl->get_APP_URL('login', 'page'));
        $ctl->assign('password_login_window', $ctl->get_windowcode());
        $ctl->assign('login_id', ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'
            ? (string)$ctl->POST('login_id')
            : (string)$ctl->decrypt($_COOKIE['login_id'] ?? ''));
        $ctl->display(__DIR__.'/Templates/password.tpl');
    }
}
