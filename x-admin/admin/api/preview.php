<?php
/** Markdown 实时预览接口 */
require_once __DIR__ . '/../../config.php';
require_once SYSTEM_PATH . '/bootstrap.php';
Auth::requireLogin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); exit;
}
header('Content-Type: text/html; charset=utf-8');
echo md_to_html(post('md', ''));
