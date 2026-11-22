<?php

/** Default entry for newly provisioned projects; application classes take precedence. */
class public_pages {
    function __construct(Controller $ctl) {
        $ctl->set_check_login(false);
    }

    function page(Controller $ctl) {
        $ctl->show_public_pages('page.tpl', null, null, null, ['css_mode' => 'minimal']);
    }
}
