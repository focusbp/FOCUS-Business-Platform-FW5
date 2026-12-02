<?php

/** Text-only Responses transport. No shared chat history, tool execution or prompt logging. */
class OpenAIResponsesClient {
    public static function buildRequest(string $input, array $options): array {
        $allowed = ['model','instructions','reasoning_effort','max_output_tokens','verbosity','timeout'];
        if (array_diff(array_keys($options), $allowed)) throw new InvalidArgumentException('未対応のResponsesオプションです。');
        if (trim($input) === '' || !mb_check_encoding($input, 'UTF-8')) throw new InvalidArgumentException('生成する入力を指定してください。');
        $model = $options['model'] ?? '';
        if (!is_string($model) || !preg_match('/\A[a-zA-Z0-9._:-]{1,200}\z/D', $model)) throw new InvalidArgumentException('モデル名が不正です。');
        $tokens = $options['max_output_tokens'] ?? 16000;
        if (!is_int($tokens) || $tokens < 1 || $tokens > 128000) throw new InvalidArgumentException('出力上限が不正です。');
        $data = ['model'=>$model, 'input'=>$input, 'max_output_tokens'=>$tokens, 'store'=>false];
        if (isset($options['instructions'])) {
            if (!is_string($options['instructions']) || !mb_check_encoding($options['instructions'], 'UTF-8')) throw new InvalidArgumentException('生成指示が不正です。');
            $data['instructions'] = $options['instructions'];
        }
        if (isset($options['reasoning_effort'])) {
            if (!in_array($options['reasoning_effort'], ['none','minimal','low','medium','high','xhigh','max'], true)) throw new InvalidArgumentException('推論レベルが不正です。');
            $data['reasoning'] = ['effort'=>$options['reasoning_effort']];
        }
        if (isset($options['verbosity'])) {
            if (!in_array($options['verbosity'], ['low','medium','high'], true)) throw new InvalidArgumentException('出力の詳しさが不正です。');
            $data['text'] = ['verbosity'=>$options['verbosity']];
        }
        $timeout = $options['timeout'] ?? 300;
        if (!is_int($timeout) || $timeout < 1 || $timeout > 600) throw new InvalidArgumentException('通信待ち時間が不正です。');
        return $data;
    }

    public static function endpoint(string $configuredUrl): string {
        $url = preg_replace('~/chat/completions/?$~', '/responses', $configuredUrl);
        if (!filter_var($url, FILTER_VALIDATE_URL) || parse_url($url, PHP_URL_SCHEME) !== 'https'
            || parse_url($url, PHP_URL_USER) !== null || parse_url($url, PHP_URL_PASS) !== null
            || parse_url($url, PHP_URL_QUERY) !== null || parse_url($url, PHP_URL_FRAGMENT) !== null
            || !str_ends_with(rtrim((string)parse_url($url, PHP_URL_PATH), '/'), '/responses')) {
            throw new InvalidArgumentException('システム設定にHTTPSのChat CompletionsまたはResponses URLを指定してください。');
        }
        return $url;
    }

    public static function parseResponse(array $response, int $httpStatus): array {
        if ($httpStatus < 200 || $httpStatus >= 300 || isset($response['error']) && $response['error'] !== null) {
            // Do not reflect API error messages containing submitted text or credentials into logs/UI.
            $code = $response['error']['code'] ?? $response['error']['type'] ?? 'request_failed';
            $code = is_string($code) ? preg_replace('/[^a-zA-Z0-9_.-]/', '', substr($code,0,80)) : 'request_failed';
            throw new RuntimeException('文章生成APIでエラーが発生しました（HTTP '.$httpStatus.' / '.$code.'）。');
        }
        if (($response['status'] ?? '') !== 'completed') {
            if (($response['incomplete_details']['reason'] ?? '') === 'max_output_tokens') throw new RuntimeException('出力上限に達して文章が途中で終了しました。出力上限を増やすか、対象を短くしてください。');
            throw new RuntimeException('文章生成が完了していません。もう一度お試しください。');
        }
        $texts = [];
        foreach ($response['output'] ?? [] as $item) {
            if (($item['type'] ?? '') === 'reasoning') continue;
            if (($item['type'] ?? '') !== 'message' || ($item['role'] ?? '') !== 'assistant' || ($item['status'] ?? '') !== 'completed') throw new RuntimeException('未対応または未完了の生成結果です。');
            foreach ($item['content'] ?? [] as $content) {
                if (($content['type'] ?? '') === 'refusal') throw new RuntimeException('この入力での文章生成は拒否されました。入力内容を確認してください。');
                if (($content['type'] ?? '') !== 'output_text' || !is_string($content['text'] ?? null)) throw new RuntimeException('文章生成の応答形式が不正です。');
                $texts[] = $content['text'];
            }
        }
        $text = implode("\n", $texts);
        if (trim($text) === '' || !mb_check_encoding($text, 'UTF-8')) throw new RuntimeException('生成された文章が空または不正です。');
        return ['text'=>$text, 'id'=>(string)($response['id'] ?? ''), 'model'=>(string)($response['model'] ?? ''), 'usage'=>$response['usage'] ?? []];
    }

    public function request(string $key, string $configuredUrl, string $input, array $options): array {
        $data = self::buildRequest($input, $options);
        $url = self::endpoint($configuredUrl);
        if (trim($key) === '') throw new RuntimeException('文章生成APIのキーが設定されていません。');
        $curl = curl_init($url);
        try {
            curl_setopt_array($curl, [CURLOPT_POST=>true, CURLOPT_RETURNTRANSFER=>true,
                CURLOPT_CONNECTTIMEOUT=>15, CURLOPT_TIMEOUT=>$options['timeout'] ?? 300,
                CURLOPT_HTTPHEADER=>['Content-Type: application/json','Authorization: Bearer '.$key],
                CURLOPT_POSTFIELDS=>json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)]);
            $raw = curl_exec($curl);
            if ($raw === false) throw new RuntimeException('文章生成APIとの通信に失敗しました（通信コード '.curl_errno($curl).'）。');
            $status = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);
        } finally { curl_close($curl); }
        try { $response = json_decode($raw, true, 512, JSON_THROW_ON_ERROR); }
        catch (JsonException $e) { throw new RuntimeException('文章生成APIから不正な応答を受信しました。'); }
        if (!is_array($response)) throw new RuntimeException('文章生成APIから不正な応答を受信しました。');
        return self::parseResponse($response, $status);
    }
}
