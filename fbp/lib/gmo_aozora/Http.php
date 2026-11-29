<?php
namespace gmo_aozora;

/** Provider responses and credentials must never be included in exception messages. */
final class ApiException extends \RuntimeException {
    public function __construct(public readonly string $errorCode, public readonly int $httpStatus = 0, public readonly bool $outcomeUnknown = false) {
        parent::__construct('GMO Aozora API: '.$errorCode.($httpStatus ? ' (HTTP '.$httpStatus.')' : ''));
    }
}

class Http {
    public function request(string $method, string $url, array $headers, ?string $body): array {
        $curl = curl_init($url);
        curl_setopt_array($curl, [
            CURLOPT_CUSTOMREQUEST => $method, CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $headers, CURLOPT_CONNECTTIMEOUT => 10, CURLOPT_TIMEOUT => 30,
            CURLOPT_FOLLOWLOCATION => false, CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
        ]);
        if ($body !== null) curl_setopt($curl, CURLOPT_POSTFIELDS, $body);
        $response = curl_exec($curl);
        $status = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);
        if ($response === false) throw new ApiException('transport_error', 0, $method === 'POST');
        return ['status' => $status, 'body' => $response];
    }
}
