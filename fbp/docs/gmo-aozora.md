# GMOあおぞらネット銀行

アプリごとに法人の銀行接続1件を管理する。共通クラスは銀行のREST APIへ直接接続し、MCPには依存しない。

## 設定

システム設定の「GMOあおぞらネット銀行」で設定を保存する。

- `$ctl->testserver()` が真：`gmo_aozora_sunabar_access_token` の法人用発行済みトークンでsunabarへ接続。
- 偽：Client ID／Secret・認証方式・スコープを使い、本番OAuthで接続。sunabarトークンへのフォールバックはない。
- 認証方式は銀行に登録した `client_secret_basic` または `client_secret_post`。既定はbasic。
- スコープは契約に合わせた `private:account private:transfer` または `corp:account corp:transfer`。照会だけの契約ではaccountのみも指定できる。
- 本番アプリに表示されるリダイレクトURIを銀行へ登録する。保存後に「銀行と接続（OAuth）」から銀行側で認可する。
- Secret・sunabarトークンは画面へ再表示しない。空欄での保存は登録値を保持する。
- 通常のテキスト・選択欄は標準コンポーネントを使う。標準フォームにpassword型がないため、秘密値2項目のみ既存システム設定と同じ空のpassword入力で実装する。
- 「接続テスト」は現在の環境で残高照会だけを行う。
- 「保存済みの認可を解除」はローカルの本番トークンを消去する。銀行側の連携解除は銀行サイトで行う。

アクセストークン・リフレッシュトークン・有効期限は内部で共有管理する。Client情報・スコープ・リダイレクトURIが変わった場合は再認可が必要。更新は有効期限の60秒前から行う。失効・401等を受けた取引の自動再送はしない。

## 呼び出し

```php
$bank = $ctl->create_gmo_aozora();
$accounts = $bank->get_accounts();
$account_id = $accounts['accounts'][0]['accountId'];
$balances = $bank->get_balances($account_id); // 省略時は全口座
$page = $bank->get_transactions($account_id, '2026-11-01', '2026-11-29');
// hasNextはboolへ正規化する。続きは同じ口座・期間とnextItemKeyで取得する。
if ($page['hasNext']) {
    $next = $bank->get_transactions($account_id, '2026-11-01', '2026-11-29', $page['nextItemKey']);
}
```

振込は利用アプリで対象・権限・金額等を確認した後に明示的に呼ぶ。共通クラス自体は振込画面や自動実行ジョブを提供しない。

```php
$request = [
    'accountId' => $account_id,
    'transferDesignatedDate' => '2026-11-30',
    'transfers' => [[
        'transferAmount' => '1000',
        'beneficiaryBankCode' => '0310',
        'beneficiaryBranchCode' => '101',
        'accountTypeCode' => '1',
        'accountNumber' => '0000001',
        'beneficiaryName' => 'ﾃｽﾄ',
    ]],
];
$fee = $bank->get_transfer_fee($request);
// 業務レコードごとに一度生成・保存した一意キーを渡す。再操作でも作り直さない。
$result = $bank->request_transfer($request, $saved_idempotency_key);
$receipt = $bank->get_transfer_request($saved_idempotency_key);
$approval = $bank->get_transfer_request_result($account_id, $result['applyNo']);
$status = $bank->get_transfer_status($account_id, $result['applyNo']);
```

- 金額・口座番号・各種コードは文字列。先頭ゼロを保持する。1回につき最大99件。
- キーは16〜128文字の英数字・`_`・`-`。例は保存済みUUID。同一キー・同一依頼の再操作では保存済みの受付応答を返し、銀行へ再送しない。内容・接続先が異なるキー再利用は拒否する。
- `accepted` は依頼受付済み。`resultCode=1` でも最終送金完了とは限らない。銀行側の承認や予約処理は結果／状況照会で確認する。
- 応答不明では台帳に `unknown` を保持して再送を拒否する。銀行側照会や取引確認を行い、キーを作り直して無条件再送しない。銀行の冪等キー保持期間（24時間）を越えてもローカル台帳は再送を抑止する。
- `rejected` は銀行が4xxで拒否した依頼。修正時は業務上の確認を経て別の依頼として扱う。
- `gmo_aozora\ApiException` は安全なエラーコード・HTTPステータス・`outcomeUnknown` を持つ。応答本文や認証値は例外に含めない。

内部の `gmo_aozora/connection` と `gmo_aozora/requests` は固定fmtのFFMで管理し、通常リリースから除外する。関連DBを全て開いてから読取り・判定し、送信前の台帳を永続化する。操作ログでは秘密値をマスクし、内部DBのスナップショットは作成しない。

## 検証範囲

専用検証アプリの `tests/gmo_aozora` に、実FFM＋模擬HTTPでの認証・重複防止・並行処理検証と、設定画面のブラウザー確認を置く。本番OAuthは契約・発行情報を用いた実接続試験が別途必要。sunabarの認可利用OFFでの成功を、本番OAuthの実接続済みとは扱わない。

仕様の正本：[法人口座API](https://gmo-aozora.com/business/api-cooperation/pdf/api-spec-corporate.pdf)、[OAuth](https://gmo-aozora.com/business/api-cooperation/pdf/auth-OAuth.pdf)。
