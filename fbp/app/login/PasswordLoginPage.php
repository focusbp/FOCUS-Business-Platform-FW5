<?php
/** Shared password entry view; LoginController delegates verification to the selected process. */
trait PasswordLoginPage {
    function password_page(Controller $ctl) {
        header('Cache-Control: no-store');
        $ctl->assign('base_template_dir', __DIR__.'/../../Templates');
        $ctl->assign('password_login_action', $ctl->get_APP_URL('login', 'check'));
        $ctl->assign('password_login_back', $ctl->get_APP_URL('login', 'page'));
        $ctl->assign('password_login_window', $ctl->get_windowcode());
        $id = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'
            ? $ctl->POST('login_id')
            : $ctl->decrypt(is_string($_COOKIE['login_id'] ?? null) ? $_COOKIE['login_id'] : '');
        $ctl->assign('login_id', is_string($id) ? $id : '');
        $ctl->display(__DIR__.'/Templates/password.tpl');
    }
}
