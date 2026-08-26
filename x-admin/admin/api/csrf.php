<?php
/** 返回当前有效的 CSRF Token（每 30 分钟由前端 AJAX 拉取续期，避免长时间编辑后保存失败） */
require_once __DIR__ . '/../../config.php';
require_once SYSTEM_PATH . '/bootstrap.php';
Auth::requireLogin();

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

// 若超过一半有效期（> 30 分钟），主动换新 token，否则返回现有 token
$t = (int)($_SESSION['csrf_t'] ?? 0);
if (time() - $t > (CSRF_EXPIRE >> 1)) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
    $_SESSION['csrf_t'] = time();
}

json_out(['token' => Auth::csrfToken(), 'expires_in' => CSRF_EXPIRE - (time() - $t)]);
