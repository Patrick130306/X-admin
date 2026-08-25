<?php
/** 单页列表 */
require_once __DIR__ . '/_init.php';
admin_head('单页管理');
show_flash();
$rows = db()->all("SELECT * FROM contents WHERE type='page' ORDER BY sort ASC, id DESC");
?>
<div class="toolbar"><span style="color:#6b7280;font-size:13px">单页用于「关于我们」「联系方式」等独立页面</span><a class="btn btn-primary" href="page-edit.php">+ 新建单页</a></div>
<div class="card" style="padding:0">
<table>
  <thead><tr><th>标题</th><th>别名</th><th class="t-center">状态</th><th>更新时间</th><th class="t-center">操作</th></tr></thead>
  <tbody>
  <?php if (empty($rows)): ?>
    <tr><td colspan="5" class="t-center" style="padding:40px;color:#9ca3af">暂无单页</td></tr>
  <?php else: foreach ($rows as $r): ?>
    <tr>
      <td><a href="page-edit.php?id=<?= $r['id'] ?>"><?= e($r['title']) ?></a></td>
      <td><code><?= e($r['slug']) ?></code></td>
      <td class="t-center"><span class="chip <?= $r['status']==='published'?'chip-pub':'chip-draft' ?>"><?= $r['status']==='published'?'已发布':'草稿' ?></span></td>
      <td><?= e(fmt_date($r['updated_at'] ?: $r['created_at'])) ?></td>
      <td class="t-center">
        <a class="btn-sm btn-primary" href="page-edit.php?id=<?= $r['id'] ?>">编辑</a>
        <a class="btn-sm btn-danger" data-confirm="确定删除该单页吗？" href="article-delete.php?id=<?= $r['id'] ?>&token=<?= e(Auth::csrfToken()) ?>">删除</a>
      </td>
    </tr>
  <?php endforeach; endif; ?>
  </tbody>
</table>
</div>
<?php admin_foot();
