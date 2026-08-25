<?php
/** 文章列表 */
require_once __DIR__ . '/_init.php';
admin_head('文章管理');
show_flash();

$kw    = trim(gp('kw', ''));
$cat   = (int)gp('cat', 0);
$status = gp('status', '');
$stat  = (int)gp('stat', 0) ?: 1;
$page  = max(1, (int)gp('page', 1));
$perPage = 15;

$where = "c.type='article'";
$params = [];
if ($kw !== '') { $where .= " AND (c.title LIKE :kw OR c.slug LIKE :kw2)"; $params[':kw']='%'.$kw.'%'; $params[':kw2']='%'.$kw.'%'; }
if ($cat) { $where .= " AND c.category_id=:cat"; $params[':cat']=$cat; }
if (in_array($status, ['published','draft'])) { $where .= " AND c.status=:st"; $params[':st']=$status; }

$total = (int)db()->val("SELECT COUNT(*) FROM contents c WHERE " . $where, $params);
$pages = max(1, (int)ceil($total / $perPage));
$page = min($page, $pages);
$offset = ($page - 1) * $perPage;

$rows = db()->all(
    "SELECT c.*, cat.name AS cat_name, cat.slug AS cat_slug
     FROM contents c LEFT JOIN categories cat ON cat.id=c.category_id
     WHERE " . $where . "
     ORDER BY c.id DESC LIMIT :lim OFFSET :off",
    array_merge($params, [':lim' => $perPage, ':off' => $offset])
);

$cats = db()->all("SELECT * FROM categories ORDER BY sort ASC, id ASC");
$baseQ = http_build_query(array_filter(['kw'=>$kw,'cat'=>$cat,'status'=>$status]));
?>
<div class="toolbar">
  <form method="get" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
    <input type="text" name="kw" placeholder="搜索标题" value="<?= e($kw) ?>" style="width:200px">
    <select name="cat" style="width:140px">
      <option value="0">全部分类</option>
      <?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>" <?= $cat==(int)$c['id']?'selected':'' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
    </select>
    <select name="status" style="width:120px">
      <option value="">全部状态</option>
      <option value="published" <?= $status==='published'?'selected':'' ?>>已发布</option>
      <option value="draft" <?= $status==='draft'?'selected':'' ?>>草稿</option>
    </select>
    <button class="btn-sm btn-primary">筛选</button>
  </form>
  <a class="btn btn-primary" href="article-edit.php">+ 写新文章</a>
</div>

<div class="card" style="padding:0">
<table>
  <thead><tr><th>标题</th><th>分类</th><th class="t-center">状态</th><th class="t-center">阅读</th><th>更新时间</th><th class="t-center">操作</th></tr></thead>
  <tbody>
  <?php if (empty($rows)): ?>
    <tr><td colspan="6" class="t-center" style="padding:40px;color:#9ca3af">暂无文章，<a href="article-edit.php">去写第一篇</a></td></tr>
  <?php else: foreach ($rows as $r): ?>
    <tr>
      <td><a href="article-edit.php?id=<?= $r['id'] ?>" style="font-weight:500"><?= e($r['title']) ?></a>
        <?php if ($r['status']==='published'): ?><a class="btn-sm btn-ghost" style="margin-left:6px" href="<?= e(setting('site_url',SITE_URL).'/article/'.rawurlencode($r['slug']).'.html') ?>" target="_blank">↗</a><?php endif; ?>
      </td>
      <td><?= $r['cat_name'] ? e($r['cat_name']) : '<span style="color:#9ca3af">未分类</span>' ?></td>
      <td class="t-center"><span class="chip <?= $r['status']==='published'?'chip-pub':'chip-draft' ?>"><?= $r['status']==='published'?'已发布':'草稿' ?></span></td>
      <td class="t-center"><?= (int)$r['views'] ?></td>
      <td><?= e(fmt_date($r['updated_at'] ?: $r['created_at'])) ?></td>
      <td class="t-center">
        <a class="btn-sm btn-primary" href="article-edit.php?id=<?= $r['id'] ?>">编辑</a>
        <a class="btn-sm btn-ghost" href="article-edit.php?copy=<?= $r['id'] ?>">复制</a>
        <a class="btn-sm btn-danger" data-confirm="确定删除该文章吗？" href="article-delete.php?id=<?= $r['id'] ?>&token=<?= e(Auth::csrfToken()) ?>">删除</a>
      </td>
    </tr>
  <?php endforeach; endif; ?>
  </tbody>
</table>
</div>

<?php if ($pages > 1): ?>
<div class="pager">
  <?php for ($i = 1; $i <= $pages; $i++): ?>
    <?php if ($i == $page): ?><span class="cur"><?= $i ?></span>
    <?php else: ?><a href="?<?= e($baseQ) ?>&page=<?= $i ?>"><?= $i ?></a><?php endif; ?>
  <?php endfor; ?>
</div>
<?php endif; ?>

<?php admin_foot();
