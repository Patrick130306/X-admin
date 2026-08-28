<?php
/** 友情链接管理 */
require_once __DIR__ . '/_init.php';
admin_head('友情链接');
show_flash();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = post('act','');
    if ($act === 'save') {
        $id = (int)post('id',0);
        $name = trim(post('name',''));
        $url = trim(post('url',''));
        $desc = trim(post('description',''));
        $sort = (int)post('sort',0);
        $status = (int)post('status',1);
        $logo = trim(post('logo',''));
        if ($name === '' || $url === '') { flash('err','请填写名称和网址'); redirect('links.php'); }
        // 协议白名单
        if (!preg_match('#^https?://#i', $url)) { flash('err','网址必须以 http:// 或 https:// 开头'); redirect('links.php'); }
        $data = ['name'=>$name,'url'=>$url,'description'=>$desc,'sort'=>$sort,'status'=>$status,'logo'=>$logo];
        if ($id) { db()->update('links',$data,'id=:id',[':id'=>$id]); flash('ok','链接已更新'); }
        else { $data['created_at']=date('Y-m-d H:i:s'); db()->insert('links',$data); flash('ok','链接已创建'); }
        // 友链出现在所有页面页脚，需全量重新生成
        try { (new StaticGenerator())->generateAll(); } catch(Throwable $e){ flash('err','静态生成失败：'.$e->getMessage()); }
        redirect('links.php');
    }
    if ($act === 'delete') {
        $id = (int)post('id',0);
        db()->delete('links','id=:id',[':id'=>$id]);
        flash('ok','已删除');
        // 友链删除同样影响所有页面页脚
        try { (new StaticGenerator())->generateAll(); } catch(Throwable $e){ flash('err','静态生成失败：'.$e->getMessage()); }
        redirect('links.php');
    }
}

$editId = (int)gp('edit',0);
$editing = ['id'=>0,'name'=>'','url'=>'','description'=>'','sort'=>0,'status'=>1,'logo'=>''];
if ($editId) { $e = db()->one('SELECT * FROM links WHERE id=:id',[':id'=>$editId]); if($e) $editing=$e; }
$links = db()->all("SELECT * FROM links ORDER BY sort ASC, id ASC");
?>
<div class="grid grid-2" style="align-items:start">
  <div class="card">
    <h2><?= $editId?'编辑链接':'新增链接' ?></h2>
    <form method="post">
      <?= Auth::csrfField() ?><input type="hidden" name="act" value="save"><input type="hidden" name="id" value="<?= (int)$editing['id'] ?>">
      <div class="form-row"><label>名称 <span class="req">*</span></label><input type="text" name="name" value="<?= e($editing['name']) ?>" required></div>
      <div class="form-row"><label>网址 <span class="req">*</span></label><input type="url" name="url" value="<?= e($editing['url']) ?>" required placeholder="https://"></div>
      <div class="form-row"><label>描述</label><input type="text" name="description" value="<?= e($editing['description']) ?>"></div>
      <div class="form-row"><label>Logo URL</label><input type="url" name="logo" value="<?= e($editing['logo']) ?>"></div>
      <div class="grid grid-2">
        <div class="form-row"><label>排序</label><input type="number" name="sort" value="<?= (int)$editing['sort'] ?>"></div>
        <div class="form-row"><label>状态</label><select name="status"><option value="1" <?= $editing['status']?'selected':'' ?>>显示</option><option value="0" <?= !$editing['status']?'selected':'' ?>>隐藏</option></select></div>
      </div>
      <button class="btn btn-primary" type="submit"><?= $editId?'更新':'添加' ?></button>
      <?php if ($editId): ?><a class="btn btn-ghost" href="links.php">取消</a><?php endif; ?>
    </form>
  </div>
  <div class="card" style="padding:0">
    <div class="toolbar" style="padding:16px 16px 0"><h2 style="margin:0">链接列表（<?= count($links) ?>）</h2></div>
    <table>
      <thead><tr><th>名称</th><th>网址</th><th class="t-center">状态</th><th class="t-center">排序</th><th class="t-center">操作</th></tr></thead>
      <tbody>
      <?php if (empty($links)): ?><tr><td colspan="5" class="t-center" style="padding:30px;color:#9ca3af">暂无友链</td></tr><?php endif; ?>
      <?php foreach ($links as $l): ?>
        <tr>
          <td><?= e($l['name']) ?></td>
          <td><a href="<?= e($l['url']) ?>" target="_blank" rel="nofollow" style="color:#6b7280;font-size:12px"><?= e(mb_substr($l['url'],0,30)) ?>…</a></td>
          <td class="t-center"><span class="chip <?= $l['status']?'chip-on':'chip-off' ?>"><?= $l['status']?'显示':'隐藏' ?></span></td>
          <td class="t-center"><?= (int)$l['sort'] ?></td>
          <td class="t-center">
            <a class="btn-sm btn-primary" href="?edit=<?= $l['id'] ?>">编辑</a>
            <form method="post" data-delete="确定删除该链接吗？" style="display:inline"><?= Auth::csrfField() ?><input type="hidden" name="act" value="delete"><input type="hidden" name="id" value="<?= $l['id'] ?>"><button class="btn-sm btn-danger" type="submit">删除</button></form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php admin_foot();
