<?php
/** Shared anonymous mail request and enrollment views; authentication stays in each service. */
trait PasskeyMailEnrollmentPage {
    function mail_request(Controller $ctl) { $this->mailEnrollmentPage($ctl,false); }
    function mail_register(Controller $ctl) { $this->mailEnrollmentPage($ctl,true); }
    private function mailEnrollmentPage(Controller $ctl,bool $registration): void {
        $s=$this->passkeyService($ctl);
        $ctl->assign('base_template_dir',__DIR__.'/../../Templates');
        $ctl->assign('mail_enrollment',[
            'registration'=>$registration,'endpoint'=>preg_replace('/^http:/','https:',$ctl->get_APP_URL('passkey','api')),
            'csrf'=>$s->csrf(),'window'=>$ctl->get_windowcode(),
            'cookie_path'=>parse_url($ctl->get_APP_URL(),PHP_URL_PATH),
            'login'=>preg_replace('/^http:/','https:',$ctl->get_APP_URL('login','page')),
            'request'=>preg_replace('/^http:/','https:',$ctl->get_APP_URL('passkey','mail_request')),
        ]);
        $ctl->display(__DIR__.'/Templates/mail_enrollment.tpl');
    }
}
