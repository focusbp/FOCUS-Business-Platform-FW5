<?php

/** Caller must hold the sliced_file FFM exclusive lock throughout each operation. */
final class SlicedUpload {
    public const MAX_CHUNK = 1048576;
    public const MAX_BYTES = 1073741824;
    public const MAX_PARTS = 10486;

    public static function owner(Controller $ctl): string {
        if (!$ctl->get_session('login') || !(int)$ctl->get_session('user_id') || !$ctl->get_windowcode()) {
            throw new DomainException('ログインしてアップロードを開始してください。');
        }
        $key = $ctl->get_session('sliced_upload_key');
        if (!is_string($key) || strlen($key) !== 64) {
            $key = bin2hex(random_bytes(32));
            $ctl->set_session('sliced_upload_key', $key);
        }
        return hash('sha256', json_encode([$key, $ctl->get_windowcode(), $ctl->get_session('appcode'),
            $ctl->get_session('user_id'), $ctl->get_session('passkey_epoch')]));
    }

    private static function number($value): int {
        if ((!is_string($value) && !is_int($value)) || !preg_match('/\A[1-9][0-9]{0,9}\z/D', (string)$value)) {
            throw new DomainException('分割番号が不正です。');
        }
        return (int)$value;
    }

    public static function owned($db, $id, string $owner): array {
        $id = self::number($id);
        $row = $db->get($id);
        if (!$row || !is_string($row['owner_hash'] ?? null) || !hash_equals($row['owner_hash'], $owner)) {
            throw new DomainException('このアップロードは利用できません。再開始してください。');
        }
        if (($row['pathname'] ?? '') !== 'sliced_'.$id) throw new DomainException('保存先が不正です。');
        return $row;
    }

    public static function receive($db, string $dir, string $owner, array $input): int {
        $part = self::number($input['k'] ?? null);
        $total = self::number($input['totalParts'] ?? null);
        $encoded = $input['slicedata'] ?? null;
        if ($total > self::MAX_PARTS || $part > $total || !is_string($encoded)
            || strlen($encoded) > 4 * (int)ceil(self::MAX_CHUNK / 3)) throw new DomainException('分割データが不正です。');
        $data = base64_decode($encoded, true);
        if ($data === false || $data === '' || strlen($data) > self::MAX_CHUNK || base64_encode($data) !== $encoded) {
            throw new DomainException('分割データが不正です。');
        }
        $id = $input['sliced_file_id'] ?? null;
        if ($part === 1) {
            if (!in_array($id, [null, '', 0, '0'], true)) throw new DomainException('開始要求が重複しています。');
            $filename = $input['filename'] ?? null;
            if (!is_string($filename) || $filename === '' || strlen($filename) > 255 || str_contains($filename, "\0")) {
                throw new DomainException('ファイル名が不正です。');
            }
            if (!is_dir($dir) && !mkdir($dir, 0700, true)) throw new RuntimeException('Upload directory unavailable.');
            $row = ['time_created'=>time(), 'filename'=>$filename, 'owner_hash'=>$owner,
                'total_parts'=>$total, 'next_part'=>1, 'bytes_written'=>0, 'flg_finish'=>0];
            $db->insert($row);
            $row['pathname'] = 'sliced_'.$row['id'];
            $db->update($row);
        } else {
            $row = self::owned($db, $id, $owner);
        }
        if ((int)$row['total_parts'] !== $total || (int)$row['next_part'] !== $part || (int)$row['flg_finish'] !== 0) {
            throw new DomainException('送信順序が不正です。アップロードを再開始してください。');
        }
        $before = (int)$row['bytes_written'];
        if ($before + strlen($data) > self::MAX_BYTES) throw new DomainException('ファイルは1GiB以内にしてください。');
        $path = $dir.'/'.$row['pathname'];
        if (is_link($path)) throw new RuntimeException('Invalid upload file.');
        $file = fopen($path, $part === 1 ? 'x+b' : 'r+b');
        if (!$file) throw new RuntimeException('Upload file unavailable.');
        try {
            if (fstat($file)['size'] !== $before) throw new RuntimeException('Upload state mismatch; restart required.');
            fseek($file, $before);
            if (fwrite($file, $data) !== strlen($data) || !fflush($file)) {
                ftruncate($file, $before);
                throw new RuntimeException('Upload write failed.');
            }
            $row['bytes_written'] = $before + strlen($data);
            $row['next_part'] = $part + 1;
            $row['flg_finish'] = $part === $total ? 1 : 0;
            $db->update($row);
        } finally { fclose($file); }
        return (int)$row['id'];
    }
}
