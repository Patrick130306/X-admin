<?php
/** 编辑器文件上传接口（图片/附件） */
require_once __DIR__ . '/../../config.php';
require_once SYSTEM_PATH . '/bootstrap.php';
Auth::requireLogin();

$csrf = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? (post('_csrf') ?? '');
if (!Auth::csrfVerify($csrf)) {
    json_out(['error' => 'CSRF 校验失败'], 419);
}
header('Content-Type: application/json; charset=utf-8');

if (empty($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
    $errMsg = '上传失败';
    if (!empty($_FILES['file']['error'])) {
        $errors = [
            UPLOAD_ERR_INI_SIZE   => '文件超过 php.ini 限制',
            UPLOAD_ERR_FORM_SIZE  => '文件超过表单限制',
            UPLOAD_ERR_PARTIAL    => '文件部分上传',
            UPLOAD_ERR_NO_FILE    => '无文件',
            UPLOAD_ERR_NO_TMP_DIR => '临时目录不存在',
            UPLOAD_ERR_CANT_WRITE => '写入失败',
            UPLOAD_ERR_EXTENSION  => '扩展阻止上传',
        ];
        $errMsg = $errors[$_FILES['file']['error']] ?? '上传错误';
    }
    json_out(['error' => $errMsg], 400);
}

$f = $_FILES['file'];
$orig = $f['name'];

// 安全：验证扩展名
$ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
$imgExt  = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'ico', 'bmp'];
$fileExt = ['pdf', 'zip', 'rar', '7z', 'txt', 'md', 'doc', 'docx', 'xls', 'xlsx',
            'ppt', 'pptx', 'mp4', 'mp3', 'wav', 'csv', 'json', 'xml', 'tar', 'gz'];
$allowExt = array_merge($imgExt, $fileExt);

if (!in_array($ext, $allowExt)) {
    json_out(['error' => '不支持的文件类型：' . $ext], 400);
}

// 安全：文件大小限制 20MB
$maxSize = 20 * 1024 * 1024;
if ($f['size'] > $maxSize) {
    json_out(['error' => '文件过大，最大支持 20MB'], 400);
}

// 安全：检查实际 MIME（防止伪装扩展名）
$finfo = function_exists('mime_content_type') ? mime_content_type($f['tmp_name']) : ($f['type'] ?: '');
$isImage = in_array($ext, $imgExt);
if ($isImage) {
    $imgMimes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/svg+xml', 'image/x-icon', 'image/bmp'];
    // SVG 的 MIME 可能是 text/xml，允许通过
    if ($ext !== 'svg' && !in_array($finfo, $imgMimes)) {
        json_out(['error' => '文件内容不是有效图片'], 400);
    }
}

// 按年月组织目录
$subDir = date('Y/m');
$uploadDir = UPLOADS_PATH . '/' . $subDir;
if (!is_dir($uploadDir)) {
    @mkdir($uploadDir, 0755, true);
}

// 生成安全文件名
$safeName = date('YmdHis') . '-' . rand_str(6) . '.' . $ext;
$dest = $uploadDir . '/' . $safeName;

if (!move_uploaded_file($f['tmp_name'], $dest)) {
    json_out(['error' => '文件保存失败'], 500);
}

$relPath = $subDir . '/' . $safeName;

// 写入数据库
try {
    db()->insert('uploads', [
        'name'       => $orig,
        'path'       => $relPath,
        'size'       => $f['size'],
        'mime'       => $finfo,
        'created_at' => date('Y-m-d H:i:s'),
    ]);
} catch (Throwable $e) {
    // 数据库写入失败不影响文件可用性
}

// 构造访问 URL
$baseUrl = rtrim(setting('site_url', SITE_URL), '/');
$url = $baseUrl . '/uploads/' . $relPath;

json_out([
    'url'      => $url,
    'name'     => $orig,
    'path'     => $relPath,
    'size'     => $f['size'],
    'is_image' => $isImage,
    'mime'     => $finfo,
]);
