---
name: fbp-chatgpt
description: Implement or troubleshoot FBP chatGPT() calls, JSON response prompts, structured AI decisions, validation and bounded retries. Use for app-owned AI chat, extraction or classification that consumes model responses.
---

# FBP chatGPT() の応答形式

## 使用前に確認

- `Controller::chatGPT()` の現行引数は prompt、role、temperature、tokens、mode。戻り値は文字列で、APIエラーの説明文の場合もある。文字列が返っただけで成功としない。
- `chatGPT_get_last_response()` でAPIのerror、message.refusal、finish_reason、contentを確認する。lengthは途中切れ。拒否・途中切れ・空文字・APIエラーを完成した回答や処理指示として扱わない。
- 現行の共通helperはresponse_formatを受け取らない。「JSONで返す」というプロンプトは形式の保証ではない。存在しないオプションを渡したり、helperがJSON Schemaを強制していると説明しない。
- 実際の引数・設定・送信先は現行コードで確認する。API側のStructured Outputsを使う場合は公式ドキュメントで対象モデル・APIの対応を確認する。

## プロンプトの注意

プログラムで読む応答は、回答本文と内部制御を分け、JSONオブジェクトの形を明示する。例えば相談回答と検索判定なら次のように指定する。

```text
これは内部の応答方針の生成です。必ず有効なJSONオブジェクト1個だけを返してください。
説明文、Markdownのコードフェンス、JSONの前後の挨拶は付けません。
利用者に見せる文章はreplyフィールド内に入れてください。
通常回答: {"action":"reply","reply":"回答本文"}
追加調査: {"action":"search","query":"調べる内容"}
actionはreplyまたはsearchのみ。選んだactionに必要なフィールドは空文字にしません。
文字列内の改行や二重引用符はJSONとしてエスケープしてください。
回答本文をプレーンテキストにするという指定はreply内だけに適用します。
```

- 必須キー、型、許可値、情報不足時に返す形式を用途に合わせて明記する。正常例だけでなく、不明・未確認をどう返すかも決める。JSONの前後に自由文を要求するなど、矛盾する指示を混ぜない。
- 固定の形式指定はsystem側、利用者の発言・検索結果・画像内の文言は参考データとして分離する。最後の発言を判断し、引用や過去の同意だけで現在の操作を確定しない。
- 会話履歴は用途ごとに分離する。通常の文章回答の履歴にJSON判定を混在させる場合も、その呼出しの出力契約を明示する。
- 利用者に見せる自然文だけを生成する用途まで、一律にJSONを要求しない。

## 受信後の検証と失敗時

1. APIの成功と応答の完結を確認してからJSONをデコードする。キーの存在だけでなく、型・許可値・必須文字列・対象IDや宛先などの業務条件を検証する。形式を満たしても実行許可や本人確認は別途必要。
2. 形式不正時は、不正だった条件を固定の指示で補い、回数上限を設けて再生成する。lengthの場合は許容量の調整を検討する。APIの一時障害と形式不正を区別し、際限なく入れ子の再試行を増やさない。
3. 不正な自由文をそのまま表示して制約を回避したり、文中のキーワードだけで送信・更新・削除へ進めない。失敗を成功・同意・送信済みと見なさず、利用者に再試行可能なエラーを返す。
4. 送信・更新を伴う処理では受付番号などで冪等性を守る。AI応答の再生成と、実際の外部操作の再実行を区別する。
5. ログは処理段階・形式不正・API状態・終了理由など、原因を切り分ける最小限の情報を残す。APIキー・画像・秘密情報を含む会話や応答の全文を安易に保存しない。

## API側で形式を制約する場合

- 形式不一致が繰り返す用途では、対応するAPIの `response_format` に `json_schema` と `strict: true` を指定する方式を検討する。JSON modeは有効なJSONを求める仕組みであり、スキーマへの一致とは区別する。
- 現行chatGPT()で実現できない場合は、既存の対応済みhelperを確認し、なければアプリ内のAPI呼出しなど適切な実装を選ぶ。アプリ修正のために無断で共通frameworkを変更しない。通常の文章生成・検索要約と、JSON判定の呼出しを分ける。
- スキーマは実際のパーサーと一致させる。対応する型・必須項目・追加プロパティ禁止・分岐の制限は最新の仕様で確認する。拒否・打ち切り・API失敗は形式指定だけでは解消しないため、引き続き検証する。
- 通常回答、各分岐、形式不正、API失敗を必要な範囲で確認し、画像を扱う場合は画像付きの経路も確認する。過去の実画像が保存されない場合は、再現用画像と元の画像を区別して報告する。

公式仕様: [Structured Outputs](https://developers.openai.com/api/docs/guides/structured-outputs)
現行helperの確認先: `fbp/lib/Controller_class.php` の chatGPT、chatGPT_get_last_response、ai_completion_request。

## Responsesによる文章生成

- `Controller::chatGPT_responses(string $input, array $options = []): array` を使える。既存の`chatGPT()`とは別の、履歴を共有しない文章専用helper。入力は文字列そのもので、末尾`.tpl`の自動展開や画像・toolsは扱わない。
- 戻り値は`text`・`id`・`model`・`usage`。HTTP/APIエラー、拒否、未完了、途中切れ、空本文、未対応の出力は例外となる。`chatGPT_get_last_response()`の対象ではない。呼出し側で例外を利用者向けに処理し、完成原稿や成功として保存しない。
- オプションは`model`（省略時システム設定）、`instructions`、`reasoning_effort`、`max_output_tokens`（既定16000、1〜128000）、`verbosity`、`timeout`（秒、既定300、1〜600）。モデル側の上限・対応する推論レベルは別途確認する。未対応オプションは拒否する。
- 認証キーと送信先はシステム設定を使用。HTTPSのChat Completions URLは末尾をResponsesへ変換し、Responses URLはそのまま使用する。任意の利用者入力から送信先や認証キーを指定しない。
- `store:false`で送信し、temperatureを送らない。入力・出力全文やキーをconsoleへ記録せず、APIエラーはHTTP状態・エラーコードを返す。DBを閉じてから通信する。既存の`chatGPT()`の引数・応答・履歴動作は変えない。
- GPT-6.1 Solの正式名は`gpt-6.1-sol`。推論レベルは`low`・`medium`・`high`・`xhigh`・`max`。確認時点の[モデル仕様](https://developers.openai.com/api/docs/models/gpt-6.1-sol)に基づく。モデルの対応条件は利用時にも確認する。

```php
$result = $ctl->chatGPT_responses($input, [
    'model' => 'gpt-6.1-sol',
    'instructions' => $instructions,
    'reasoning_effort' => 'medium',
    'max_output_tokens' => 24000,
]);
$body = $result['text'];
```

実装: `lib/OpenAIResponsesClient_class.php`と`Controller::chatGPT_responses`。共通検証アプリで、実APIの短文生成と要求形式・複数テキスト出力・拒否・途中切れ・空応答・HTTP/API失敗を確認する。
