<?php
require_once __DIR__.'/blog_pages.php';
class public_pages {
    use public_blog_pages;
    public function __construct(Controller $ctl) {
        $ctl->set_check_login(false);
    }
}
