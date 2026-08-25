<?php
/** 备份下载 */
require_once __DIR__ . '/_init.php';
$name = basename(gp('f',''));
if (!preg_match('/^backup-.*\.db$/', $name)) { flash('err','非法文件'); redirect('database.php'); }
$path = DATA_PATH . '/' . $name;
if (!is_file($path)) { flash('err','文件不存在'); redirect('database.php'); }
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="'.$name.'"');
header('Content-Length: '.filesize($path));
readfile($path);
exit;
