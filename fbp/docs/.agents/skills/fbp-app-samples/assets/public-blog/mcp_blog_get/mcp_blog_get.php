<?php
require_once dirname(__DIR__).'/blog_mcp/blog_mcp.php';
class mcp_blog_get extends blog_mcp {
    protected function action(): string { return 'get'; }
}
