<?php
namespace FBP\Routing;
interface URLFormater {
    public function get_app_url(array $setting, $class = null, $function = null, $params = null, $options = []);
}
