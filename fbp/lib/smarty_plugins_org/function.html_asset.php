<?php
require_once __DIR__.'/../HtmlAssets.php';
function smarty_function_html_asset($params, Smarty_Internal_Template $template) {
    $ctl=$template->getTemplateVars('_ctl') ?? $template->getTemplateVars('ctl') ?? Controller_class::getInstance();
    return $ctl instanceof Controller ? HtmlAssets::tags($ctl,(string)($params['key']??'')) : '';
}
