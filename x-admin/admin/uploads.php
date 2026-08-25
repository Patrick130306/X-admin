<?php
/** 文件上传管理 */
require_once __DIR__ . '/_init.php';
admin_head('文件上传');
show_flash();

if (!is_dir(UPLOADS_PATH)) @mkdir(UPLOADS_PATH, 0755, true);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = post('act','');
    if ($act === 'upload') {
        if (empty($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
            flash('err','上传失败：'.($_FILES['file']['error'] ?? '无文件'));
            redirect('uploads.php');
        }
        $f = $_FILES['file'];
        $orig = $f['name'];
        // 安全：仅允许常见类型，重命名
        $ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
        $allow = ['jpg','jpeg','png','gif','webp','svg','ico','pdf','zip','rar','7z','txt','md','doc','docx','xls','xlsx','mp4','mp3'];
        if (!in_array($ext, $allow)) { flash('err','不支持的文件类型：'.$ext); redirect('uploads.php'); }
        $name = date('YmdHis').'-'.rand_str(6).'.'.$ext;
        $subDir = date('Y/m');
        $uploadDir = UPLOADS_PATH.'/'.$subDir;
        if (!is_dir($uploadDir)) @mkdir($uploadDir, 0755, true);
        $dest = $uploadDir.'/'.$name;
        if (!move_uploaded_file($f['tmp_name'], $dest)) { flash('err','文件保存失败'); redirect('uploads.php'); }
        $mime = function_exists('mime_content_type') ? mime_content_type($dest) : $f['type'];
        $relPath = $subDir.'/'.$name;
        db()->insert('uploads',['name'=>$orig,'path'=>$relPath,'size'=>$f['size'],'mime'=>$mime,'created_at'=>date('Y-m-d H:i:s')]);
        $url = setting('site_url', SITE_URL).'/uploads/'.$relPath;
        flash('ok','上传成功，URL：'.$url);
        redirect('uploads.php');
    }
    if ($act === 'delete') {
        $id = (int)post('id',0);
        $u = db()->one('SELECT * FROM uploads WHERE id=:id',[':id'=>$id]);
        if ($u) {
            $p = UPLOADS_PATH.'/'.$u['path'];
            if (is_file($p)) @unlink($p);
            db()->delete('uploads','id=:id',[':id'=>$id]);
            flash('ok','已删除');
        }
        redirect('uploads.php');
    }
}

$uploads = db()->all("SELECT * FROM uploads ORDER BY id DESC LIMIT 100");
$upUrl = setting('site_url', SITE_URL).'/uploads';
$totalSize = 0;
if (is_dir(UPLOADS_PATH)) {
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(UPLOADS_PATH, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) if ($f->isFile()) $totalSize += $f->getSize();
}
?>
<div class="card">
  <h2>上传文件</h2>
  <form method="post" enctype="multipart/form-data" style="display:flex;gap:8px;align-items:center">
    <?= Auth::csrfField() ?><input type="hidden" name="act" value="upload">
    <input type="file" name="file" required>
    <button class="btn btn-primary" type="submit">上传</button>
    <span style="color:#9ca3af;font-size:12px">支持 jpg/png/gif/pdf/zip 等，目录总大小 <?= size_h($totalSize) ?></span>
  </form>
  <div class="hint">说明：上传的文件保存在站点根目录下的 <code>uploads/</code>，按年月自动归档，访问地址形如 <code><?= e($upUrl) ?>/文件名</code>。</div>
</div>

<div class="card" style="padding:0">
  <div class="toolbar" style="padding:16px 16px 0"><h2 style="margin:0">文件列表（<?= count($uploads) ?>）</h2></div>
  <div class="upload-grid" style="padding:16px">
    <?php if (empty($uploads)): ?><p style="color:#9ca3af;text-align:center;padding:20px">暂无上传文件</p><?php endif; ?>
    <?php foreach ($uploads as $u):
      $url = $upUrl.'/'.$u['path'];
      $isImg = preg_match('/\.(jpg|jpeg|png|gif|webp|svg)$/i', $u['name']);
    ?>
      <div class="upload-item">
        <?php if ($isImg): ?>
          <a href="<?= e($url) ?>" target="_blank"><img src="<?= e($url) ?>" alt="<?= e($u['name']) ?>"></a>
        <?php else: ?>
          <a href="<?= e($url) ?>" target="_blank" class="file-icon">📄</a>
        <?php endif; ?>
        <div class="name"><?= e($u['name']) ?><br><span style="color:#9ca3af;font-size:11px"><?= size_h($u['size']) ?></span></div>
        <div style="display:flex;gap:4px;padding:6px;border-top:1px solid var(--border)">
          <button class="btn-sm btn-ghost" onclick="navigator.clipboard.writeText('<?= e($url) ?>');alert('已复制：<?= e($url) ?>')">复制URL</button>
          <form method="post" data-confirm="确定删除该文件吗？"><?= Auth::csrfField() ?><input type="hidden" name="act" value="delete"><input type="hidden" name="id" value="<?= $u['id'] ?>"><button class="btn-sm btn-danger" type="submit">删除</button></form>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</div>
<?php admin_foot();
