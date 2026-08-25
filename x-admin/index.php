<?php
/**
 * X-admin v0.1.6 入口文件
 *
 * 设计理念：动静分离。
 * - 前端站点由站点根目录下的静态 HTML 直接提供，Nginx/Apache 直出不经过 PHP
 * - 本文件仅作为：1) 安装引导  2) 后台入口跳转  3) 静态缺失时的兼容回退
 *
 * 目录结构：站点根放静态文件（index.html、article/ 等），代码位于 x-admin/ 子目录
 *           后台通过 /x-admin/admin/ 访问
 */

require_once __DIR__ . '/config.php';

// 未安装则跳转安装
if (!file_exists(DB_FILE)) {
    header('Location: ' . ADMIN_URL . '/install.php');
    exit;
}

// 默认跳转后台管理
header('Location: ' . ADMIN_URL . '/index.php');
