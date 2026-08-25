<?php
/** 退出登录 */
require_once __DIR__ . '/../config.php';
require_once SYSTEM_PATH . '/bootstrap.php';
Auth::logout();
redirect(ADMIN_URL . '/login.php');
