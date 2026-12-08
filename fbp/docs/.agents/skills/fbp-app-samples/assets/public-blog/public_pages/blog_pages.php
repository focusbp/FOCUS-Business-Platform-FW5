<?php
/** Public blog: server-rendered archive links and one canonical URL per post. */
trait public_blog_pages {
    private function blog_rows(Controller $ctl): array {
        $now = time();
        $rows = array_values(array_filter($ctl->db('site_blog')->getall(),
            static fn($r) => (int)($r['status'] ?? 0) === 1 && (int)($r['posted_at'] ?? 0) > 0 && (int)$r['posted_at'] <= $now));
        usort($rows, static fn($a, $b) => ((int)$b['posted_at'] <=> (int)$a['posted_at']) ?: ((int)$b['id'] <=> (int)$a['id']));
        return $rows;
    }

    private function blog_url(Controller $ctl, array $row): string {
        return $ctl->get_APP_URL('public_pages', 'blog', ['id' => $ctl->encrypt((string)$row['id'])]);
    }

    private function blog_sitemap_urls(Controller $ctl): array {
        $urls = [$ctl->get_APP_URL('public_pages', 'blog')];
        foreach ($this->blog_rows($ctl) as $row) $urls[] = $this->blog_url($ctl, $row);
        return $urls;
    }

    public function blog(Controller $ctl): void {
        $rows = $this->blog_rows($ctl);
        $raw = $ctl->GET('id');
        $selected = $rows[0] ?? null;
        if ($raw !== null && $raw !== '') {
            if (!is_string($raw) || strlen($raw) > 256) { $ctl->res_not_found(); return; }
            $id = $ctl->decrypt($raw);
            $selected = null;
            if (is_string($id) && ctype_digit($id)) {
                foreach ($rows as $row) {
                    if ((string)$row['id'] === $id) { $selected = $row; break; }
                }
            }
            if ($selected === null) { $ctl->res_not_found(); return; }
        }
        $archives = [];
        foreach ($rows as $row) {
            $month = date('Y-m', (int)$row['posted_at']);
            if (!isset($archives[$month])) {
                $archives[$month] = ['key' => $month, 'label' => date('Y年n月', (int)$row['posted_at']), 'posts' => []];
            }
            $archives[$month]['posts'][] = ['title' => $row['title'], 'url' => $this->blog_url($ctl, $row),
                'selected' => $selected !== null && (int)$selected['id'] === (int)$row['id']];
        }
        $ctl->assign('blog_index_url', $ctl->get_APP_URL('public_pages', 'blog'));
        $ctl->assign('site_current', 'blog');
        $ctl->assign('site_nav_current', 'blog');
        $ctl->assign('site_page_title', ($selected ? $selected['title'].' | ' : '').'ブログ');
        $description = $selected ? trim(preg_replace('/\s+/u', ' ', strip_tags((string)$selected['body']))) : 'ブログです。年月別に投稿をご覧いただけます。';
        $ctl->assign('site_page_description', mb_substr($description, 0, 150));
        $ctl->assign('site_canonical_url', $selected ? $this->blog_url($ctl, $selected) : $ctl->get_APP_URL('public_pages', 'blog'));
        $ctl->assign('viewport_public', 'width=device-width, initial-scale=1');
        $ctl->assign('blog_archives', $archives);
        $ctl->assign('blog_selected_month', $selected ? date('Y-m', (int)$selected['posted_at']) : '');
        // Projected fields only: upload identifiers and internal metadata stay on the server.
        $ctl->assign('blog_post', $selected ? ['title' => $selected['title'], 'body' => $selected['body'],
            'date' => date('Y年n月j日', (int)$selected['posted_at']), 'datetime' => date('c', (int)$selected['posted_at']),
            'image_url' => empty($selected['image']) ? '' : $ctl->get_APP_URL('public_pages', 'blog_image', ['id' => $ctl->encrypt((string)$selected['id'])])] : null);
        $ctl->show_public_pages('blog.tpl', '_blog_head.tpl', null, null, ['css_mode' => 'minimal']);
    }

    public function blog_image(Controller $ctl): void {
        $raw = $ctl->GET('id');
        if (!is_string($raw) || strlen($raw) > 256) { $ctl->res_not_found(); return; }
        $id = $ctl->decrypt($raw);
        if (!is_string($id) || !ctype_digit($id)) { $ctl->res_not_found(); return; }
        $row = $ctl->db('site_blog')->get((int)$id);
        if (!$row || (int)$row['status'] !== 1 || (int)$row['posted_at'] <= 0 || (int)$row['posted_at'] > time() || empty($row['image'])) {
            $ctl->res_not_found(); return;
        }
        $file = $ctl->get_file_info($row['image'], false);
        $path = (string)($file['path'] ?? '');
        if ($path === '' || !$ctl->is_saved_file($path)) { $ctl->res_not_found(); return; }
        $ctl->res_saved_image($path, false);
    }
}
