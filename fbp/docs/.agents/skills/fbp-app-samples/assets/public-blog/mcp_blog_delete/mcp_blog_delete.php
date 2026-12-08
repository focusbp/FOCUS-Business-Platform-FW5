<?php
require_once dirname(__DIR__).'/blog_mcp/blog_mcp.php';
class mcp_blog_delete extends blog_mcp {
    protected function action(): string { return 'delete'; }
}
