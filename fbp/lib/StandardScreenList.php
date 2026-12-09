<?php
require_once __DIR__.'/StandardScreenAction.php';

/** Display-only enrichment after the standard search and authorization. */
final class StandardScreenList {
    public function __construct(
        public readonly string $table,
        public array $fields,
        public array $rows,
    ) {}

    public function prepare(Controller $ctl, string $class): bool {
        $handler = StandardScreenAction::handler($ctl, $class, 'prepare_list');
        if ($handler === null) return false;
        $before = $this->rows;
        $handler->prepare_list($ctl, $this);
        // A display hook cannot add/reorder records or alter saved values and IDs.
        if (array_keys($before) !== array_keys($this->rows)) throw new RuntimeException('一覧のレコード構成は変更できません。');
        foreach ($before as $key => $row) {
            if (!is_array($this->rows[$key])) throw new RuntimeException('一覧行は配列で指定してください。');
            foreach ($row as $name => $value) {
                if (!array_key_exists($name, $this->rows[$key]) || $this->rows[$key][$name] !== $value) {
                    throw new RuntimeException('一覧の保存済み項目は変更できません。');
                }
            }
        }
        $seen = [];
        foreach ($this->fields as $field) {
            $name = $field['parameter_name'] ?? null;
            if (!is_string($name) || $name === '' || isset($seen[$name])) throw new RuntimeException('一覧項目を重複なく指定してください。');
            $seen[$name] = true;
        }
        return true;
    }
}
