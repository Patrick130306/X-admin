<?php
/** 标签创建接口（编辑器内联创建） */
require_once __DIR__ . '/../../config.php';
require_once SYSTEM_PATH . '/bootstrap.php';
Auth::requireLogin();
$csrf = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? (post('_csrf') ?? '');
if (!Auth::csrfVerify($csrf)) {
    json_out(['error'=>'CSRF 校验失败'], 419);
}
header('Content-Type: application/json; charset=utf-8');
$name = trim(post('name',''));
if ($name === '') json_out(['error'=>'标签名不能为空'], 400);
$slug = make_slug($name, 'tag');
// 已存在直接返回
$ex = db()->one('SELECT * FROM tags WHERE slug=:s', [':s'=>$slug]);
if ($ex) json_out(['id'=>(int)$ex['id'], 'name'=>$ex['name']]);
try {
    $id = (int)db()->insert('tags', ['name'=>$name, 'slug'=>$slug, 'created_at'=>date('Y-m-d H:i:s')]);
    json_out(['id'=>$id, 'name'=>$name]);
} catch (Throwable $e) {
    json_out(['error'=>'创建失败：'.$e->getMessage()], 500);
}
