<?php

final class NoteName {
    // ノート名禁止リスト / ノート内部名の予約名 / reserved note names (tb_name).
    // 項目名用のFFM::prohibition_item_nameとは別。追加する予約名はここで一元管理する。
    private const RESERVED_NAMES = ['url_formater', 'rewrite', 'routing'];

    public static function error(string $name, ?string $existingName = null): ?string {
        // 既存ノートの表示・内部名を変えない設定更新は妨げない。
        if ($name === $existingName || !in_array($name, self::RESERVED_NAMES, true)) {
            return null;
        }
        return 'ノート内部名「' . $name . '」はシステム予約名のため使用できません。';
    }

    public static function assertAvailable(string $name, ?string $existingName = null): void {
        $error = self::error($name, $existingName);
        if ($error !== null) {
            throw new InvalidArgumentException($error);
        }
    }
}
