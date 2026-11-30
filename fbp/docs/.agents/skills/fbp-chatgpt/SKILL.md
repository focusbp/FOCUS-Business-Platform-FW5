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
