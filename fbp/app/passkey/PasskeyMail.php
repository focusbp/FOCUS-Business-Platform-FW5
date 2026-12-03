<?php
/** Fixed passkey mail content and URL generation shared by every authentication adapter. */
final class PasskeyMail {
    public static function render(Controller $ctl,string $purpose,string $registrationUrl,string $siteHost=''): array {
        $files=['recovery'=>'recovery_mail.json','enrollment'=>'enrollment_mail.json'];
        if (!isset($files[$purpose])) throw new RuntimeException('Invalid passkey mail purpose.');
        $mail=json_decode(file_get_contents(__DIR__.'/Templates/'.$files[$purpose]),true,8,JSON_THROW_ON_ERROR);
        if (!is_array($mail)||count($mail)!==2||!is_string($mail['subject']??null)||trim($mail['subject'])===''
            ||strlen($mail['subject'])>200||strpbrk($mail['subject'],"\r\n")!==false
            ||!is_string($mail['body']??null)||strlen($mail['body'])>8000
            ||substr_count($mail['body'],'{{passkey_recovery_url}}')!==1
            ||substr_count($mail['body'],'{{login_url}}')!==1) throw new RuntimeException('Invalid fixed passkey mail template.');
        $loginUrl=preg_replace('/^http:/','https:',$ctl->get_APP_URL('login','page'));
        if ($siteHost!=='') {
            $parts=parse_url($loginUrl);
            $loginUrl='https://'.$siteHost.($parts['path']??'/').(isset($parts['query'])?'?'.$parts['query']:'');
        }
        $registration=parse_url($registrationUrl);$login=parse_url($loginUrl);
        if (!$registration||!$login||($registration['scheme']??'')!=='https'||($login['scheme']??'')!=='https'
            ||empty($registration['host'])||$registration['host']!==($login['host']??'')
            ||($registration['port']??443)!==($login['port']??443)
            ||isset($registration['user'])||isset($login['user'])) throw new RuntimeException('Invalid passkey mail URLs.');
        $mail['body']=strtr($mail['body'],['{{passkey_recovery_url}}'=>$registrationUrl,'{{login_url}}'=>$loginUrl]);
        return $mail;
    }
    public static function deliver(Controller $ctl,string $email,array $mail): void {
        $ctl->send_mail_string(null,$email,$mail['subject'],$mail['body'],null,true,['sensitive'=>true]);
    }
}
