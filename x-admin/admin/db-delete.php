<?php
/** 备份删除 */
require_once __DIR__ . '/_init.php';
$name = basename(gp('f',''));
$token = gp('token','');
// GET 删除需校验 token
if (!Auth::csrfVerify($token)) { flash('err','非法请求'); redirect('database.php'); }
if (!preg_match('/^backup-.*\.db$/', $name)) { flash('err','非法文件'); redirect('database.php'); }
$path = DATA_PATH . '/' . $name;
if (is_file($path)) @unlink($path);
flash('ok','备份已删除');
redirect('database.php');
