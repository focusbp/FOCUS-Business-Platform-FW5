<div class="setting_tab_inner">
    <form id="push_preferences" onsubmit="return false;">
        <table class="setting_detail_table">
            <tr><th>Webプッシュ通知</th><td><label><input type="checkbox" name="enabled" value="1" {if $push_cfg.enabled}checked{/if}> 通知を有効にする</label></td></tr>
            <tr><th>PWA</th><td><label><input type="checkbox" name="pwa" value="1" {if $push_cfg.pwa}checked{/if}> ホーム画面への追加に対応する</label></td></tr>
            <tr><th>アプリ名</th><td><input type="text" name="name" maxlength="64" value="{$push_cfg.name}"></td></tr>
            <tr><th>ホーム画面の表示名</th><td><input type="text" name="short" maxlength="24" value="{$push_cfg.short}"></td></tr>
            <tr><th>起動ページ</th><td><input type="text" name="start" value="{$push_cfg.start}" placeholder="public_pages*page"> アプリ内の相対パス</td></tr>
            <tr><th>アイコン</th><td><input type="text" name="icon" value="{$push_cfg.icon}" placeholder="任意"> アプリ内のPNG画像の相対パス</td></tr>
            <tr><th>テーマカラー</th><td><input type="color" name="color" value="{$push_cfg.color}"></td></tr>
            <tr><th>起動時の表示</th><td><select name="display"><option value="standalone">アプリ表示</option><option value="fullscreen" {if $push_cfg.display == 'fullscreen'}selected{/if}>全画面</option></select></td></tr>
        </table>
        <div class="setting_tab_actions">
            <button type="button" class="ajax-link" data-class="web_push" data-function="save" data-form="push_preferences">通知とPWAの設定を保存</button>
        </div>
    </form>
    <p role="status">{$push_notice}</p>
    {if $push_cfg.enabled}
        <p>通常配信には「定期実行」で web_push の run を登録してください。</p>
        {web_push_button management=true}
        <button type="button" class="ajax-link" data-class="web_push" data-function="test">自分の登録端末にテスト送信</button>
    {/if}
    <button type="button" class="ajax-link" data-class="web_push" data-function="page">一覧を更新</button>
    <h3>登録端末　{$push_people}人・{$push_devices|count}台</h3>
    <table class="moredata">
        <thead><tr><th>端末ID</th><th>通知先</th><th>端末</th><th>最終登録</th><th>操作</th></tr></thead>
        <tbody>{foreach $push_devices as $device}
            <tr><td>{$device.id}</td><td>{$device.owner}</td><td>{$device.device}</td><td>{$device.seen}</td>
            <td><button type="button" class="ajax-link" data-class="web_push" data-function="revoke" data-id="{$device.id}">登録解除</button></td></tr>
        {foreachelse}<tr><td colspan="5">登録端末はありません。</td></tr>{/foreach}</tbody>
    </table>
    <h3>送信予約　{$push_pending|count}件</h3>
    <table class="moredata"><thead><tr><th>予定日時</th><th>通知先</th><th>端末ID</th><th>試行回数</th><th>操作</th></tr></thead>
    <tbody>{foreach $push_pending as $job}
        <tr><td>{$job.due}</td><td>{$job.owner}</td><td>{$job.device}</td><td>{$job.attempt}</td><td><button type="button" class="ajax-link" data-class="web_push" data-function="cancel" data-id="{$job.id}">取消</button></td></tr>
    {foreachelse}<tr><td colspan="5">送信待ちはありません。</td></tr>{/foreach}</tbody></table>
    <h3>送信履歴（直近100件）</h3>
    <p>配信受付は端末への到達や閲覧を保証するものではありません。</p>
    <table class="moredata"><thead><tr><th>予定日時</th><th>通知先</th><th>端末ID</th><th>状態</th><th>応答</th><th>クリック日時</th></tr></thead>
    <tbody>{foreach $push_history as $job}
        <tr><td>{$job.due}</td><td>{$job.owner}</td><td>{$job.device}</td><td>{$push_labels[$job.state]}</td><td>{$job.code}</td><td>{$job.clicked}</td></tr>
    {foreachelse}<tr><td colspan="6">履歴はありません。</td></tr>{/foreach}</tbody></table>
</div>
