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

## 暗号化保管（2026-12-09、導入には環境設定・移行が必要）

銀行のClient Secret、sunabarトークン、OAuth access/refresh tokenはAES-256-GCMで保存する。入力上限128バイトは維持し、固定fmtの保存領域のみ512バイトへ拡張した。設定画面・連携設定APIでの保存を暗号化し、銀行Clientが必要なときに復号する。FFMの直接操作で平文が書かれた場合は銀行Clientが拒否し、自動的な平文利用へ戻さない。

`FBP_BANK_TOKEN_KEY_FILE`を信頼できるWeb/CLIの環境設定から渡す。パスの既定値・固定ディレクトリは設けず、鍵自体を環境変数へ入れない。通常のHTTPヘッダーや画面入力をパスとして使わない。鍵は実アプリ基点の外の通常ファイルに置き、他者の全アクセスとグループの書込みを拒否する。管理者所有・アプリ専用グループ読取り、または実行者所有の読取り専用などを使う。公開領域外の配置、専用OSユーザーの分離、親ディレクトリの保護は配置者が確認する。Web設定だけではCLI/cronへ渡らないため両方の実行元を設定する。

鍵ファイルはJSONで`version:1`、`active`（鍵ID）、`keys`（鍵IDから32バイトの乱数鍵のBase64への対応）を持つ。鍵IDは英数・ハイフン・アンダースコア32文字以内。鍵ファイルはソース・リリース・通常のアプリバックアップへ含めず、秘密管理手順で復旧用の暗号化保管先を別途確保する。紛失時は復号できないため、再設定・再認可が必要になる。rootやアプリ実行権限の侵害まで防ぐ仕組みではない。

各値には鍵ID、ランダム12バイトIV、16バイト認証タグと暗号文を保持する。アプリ基点の名前・test/production区分・保存項目・鍵IDを追加認証データに束縛する。アプリ名の変更や環境コピーは、そのままでは復号できない。移動時は移行元文脈で明示的に処理する。復号鍵を本番・開発で使い回さない。

`open_basedir`を使う環境では、対象アプリの許可範囲へ鍵の専用ディレクトリだけを追加する。制限を全面解除しない。CLI限定の`gmo_aozora::storage_check`は鍵利用・保存済み暗号文の認証・メモリー内往復を確認し、件数と成功状態だけを返す。銀行通信は行わない。CLIでは環境区分を明示し、本番を既定のテスト文脈で移行しない。移行後のCLI sessionにも暗号化済みの設定を入れる。Controllerの内部設定保存でも旧sessionの平文を再保存せず暗号化し、認証済みの暗号文は保持する。

既存値の暗号化・鍵世代更新には、承認済みのCLIから`gmo_aozora::migrate_storage`を使用する。Web実行は拒否する。値は出力せず移行件数だけを返す。旧世代鍵を残したkeyringで新activeへ再暗号化し、検証後に旧鍵廃棄を判断する。現在の全対象値を検証してから書き込み、FFMの排他を使用する。複数ファイルにまたがる処理なので障害時は状態を再確認して再開する。鍵や移行に失敗した状態で銀行APIへ接続しない。

本番への配布前に、鍵配置・Web/CLI環境設定・旧形式からの移行を計画し、他の銀行連携アプリにも適用条件を確認する。全サーバーへの無条件配布はしない。旧ログ・バックアップに平文が含まれる可能性は別途調査する。現在の操作ログは銀行秘密値をマスクし、銀行DB・設定DBのFFM内部snapshotは作らないが、過去の保存物や外部バックアップを自動削除するものではない。

## トークンの期限超過・失効時の削除（2026-12-09）

`expires_at`は銀行が返す`expires_in`から計算したaccess tokenの期限。期限超過時は`cleanup_expired()`でaccess token欄を空欄へ上書きし、`sync_writes()`する。FFMの`delete()`は削除印だけなので使用しない。通常API利用前と接続状態確認時にも実行し、CLI限定の`gmo_aozora::cleanup_expired`から無通信で定期実行できる。実行環境の既定値に依存せず本番文脈を明示する。

削除と更新は同じFFM排他で直列化し、最新の保存値を読んで判定する。更新後の有効なaccess tokenを遅れて削除しないことを別プロセスの並行実行で検証する。定期実行だけでは次回走査まで遅延があるため、運用側に間隔・実行結果・欠測確認を記録する。sunabarの手動発行トークンにはOAuthの期限を推測して適用しない。

2026-12-11に利用者が提示した銀行担当者回答でrefresh tokenの有効期間90日（7,776,000秒）を確認。`refresh_expires_at`を固定fmtに追加し、認可コード交換の要求開始時刻から90日を保存する。銀行側の発行より遅い起点を使わないため、応答受信時刻ではなく要求開始時刻を採用する。更新時に同じ／別のrefresh tokenが返っても当初の期限を延長せず、再認可でのみ90日を再設定する。これは更新による銀行側の期限延長を仮定しない保守的なローカル保存上限であり、銀行のローテーション仕様の断定ではない。

refresh期限到達（期限と現在時刻が同じ場合を含む）にはaccess/refreshを現用DBから上書き消去し、認可情報も解除する。accessが既に空でもrefreshを削除する。旧形式はFFMの形式変更で列を追加し、期限不明の既存refreshは次の走査・利用前に消去して再認可を要求する。銀行通信や復号は不要。新期限を後付けして旧トークンの寿命を延長しない。

更新要求に対するHTTP 400・`invalid_grant`が明示され、結果不明でない場合も両トークンを消去する。`invalid_client`、一時障害、5xx、タイムアウトでは期限内のrefreshを保持し、自動再送しない。sunabarにはこのOAuth期限を適用しない。

実FFM・模擬HTTPで90日保存、同一／別トークンへの更新での期限維持、期限到達時の現用DBバイト消去、旧形式・期限不明の消去、API送信前の拒否、更新と削除の並行処理を確認する。銀行との本番OAuth実接続は別途必要。現用DBの上書きは、過去のバックアップや媒体上の全コピーの消去を保証しない。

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
