<?php
namespace FBP\Routing;
require_once __DIR__."/URLFormater.php";
final class DefaultURLFormater implements URLFormater {
	public function get_app_url(array $setting, $class = null, $function = null, $params = null, $options = []) {
		$protocol = (string) ($setting["app_url_protocol"] ?? "0");
		$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https" : "http";
		if ($protocol === "1") {
			$scheme = "https";
		} elseif ($protocol === "2") {
			$scheme = "http";
		}

		// ホスト名（例: example.com）
		$host = $_SERVER['HTTP_HOST'] ?? '';

		// リクエストされているパスのディレクトリ（例: /foo）
		$dir = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');

		// ベースURLを組み立てる
		$url = $scheme . '://' . $host . ($dir === '' ? '' : $dir);

		if (endsWith($url, "/fbp")) {
			$url = substr($url, 0, -strlen("/fbp"));
		}
		if (endsWith($url, "/")) {
			$url = substr($url, 0, -strlen("/"));
		}

		$query_format = is_array($options) ? (string) ($options["query_format"] ?? "standard") : "standard";
		$query_separator = $query_format === "legacy" ? "&" : "?";

		// params (auto URL-encode)
		$p = "";
		if ($params != null) {
			if (is_array($params)) {
				$q = http_build_query($params, "", "&", PHP_QUERY_RFC3986);
				if ($q !== "") {
					$p = $query_separator . $q;
				}
			} else {
				$p = $query_separator . (string) $params;
			}
		}

		if ($class == null) {
			return $url . "/$function$p";
		} else {
			return $url . "/$class*$function$p";
		}
	}

}
