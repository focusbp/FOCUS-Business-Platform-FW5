<?php

function smarty_function_web_push_button($params, Smarty_Internal_Template $template) {
    $ctl = $template->getTemplateVars('_ctl') ?? $template->getTemplateVars('ctl');
    return $ctl->web_push()->button(!empty($params['management']));
}
