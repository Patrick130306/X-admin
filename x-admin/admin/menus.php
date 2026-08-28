<?php
/** 导航菜单管理 */
require_once __DIR__ . '/_init.php';
admin_head('导航菜单');
show_flash();

// 处理提交
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = post('act','');
    if ($act === 'save') {
        $id     = (int)post('id',0);
        $name   = trim(post('name',''));
        $url    = trim(post('url',''));
        $target = post('target','_self') === '_blank' ? '_blank' : '_self';
        $parent = (int)post('parent_id',0);
        $sort   = (int)post('sort',0);
        $status = (int)post('status',1);
        if ($name === '') { flash('err','请填写菜单名称'); redirect('menus.php'); }
        // 安全：外部链接协议白名单；内部路径禁止协议前缀
        if ($url !== '' && $url !== '/') {
            if (preg_match('#^[a-z]+://#i', $url)) {
                if (!preg_match('#^https?://#i', $url)) { flash('err','外部链接仅支持 http/https'); redirect('menus.php'); }
            } else {
                // 内部路径：禁止 .. 防目录穿越，去掉前导 /
                $url = ltrim($url, '/');
                if (strpos($url, '..') !== false) { flash('err','内部路径不能包含 ..'); redirect('menus.php'); }
            }
        }
        // 父菜单不能选自己
        if ($id && $parent === $id) { flash('err','父级菜单不能选自身'); redirect('menus.php'); }
        $data = ['name'=>$name,'url'=>$url,'target'=>$target,'parent_id'=>$parent,'sort'=>$sort,'status'=>$status];
        if ($id) { db()->update('menus',$data,'id=:id',[':id'=>$id]); flash('ok','菜单已更新'); }
        else { $data['created_at']=date('Y-m-d H:i:s'); db()->insert('menus',$data); flash('ok','菜单已创建'); }
        // 导航变化需重新生成所有静态页（菜单出现在每个页面 header）
        try { (new StaticGenerator())->generateAll(); } catch(Throwable $e){ flash('err','静态生成失败：'.$e->getMessage()); }
        redirect('menus.php');
    }
    if ($act === 'delete') {
        $id = (int)post('id',0);
        // 子菜单一并删除（仅一级，简单处理）
        db()->run("DELETE FROM menus WHERE parent_id=:id",[':id'=>$id]);
        db()->delete('menus','id=:id',[':id'=>$id]);
        flash('ok','菜单已删除');
        try { (new StaticGenerator())->generateAll(); } catch(Throwable $e){ flash('err','静态生成失败：'.$e->getMessage()); }
        redirect('menus.php');
    }
}

$editId = (int)gp('edit',0);
$editing = ['id'=>0,'name'=>'','url'=>'','target'=>'_self','parent_id'=>0,'sort'=>0,'status'=>1];
if ($editId) { $e = db()->one('SELECT * FROM menus WHERE id=:id',[':id'=>$editId]); if($e) $editing=$e; }

// 顶级菜单列表（供父级选择；排除自身）
$topMenus = db()->all("SELECT * FROM menus WHERE parent_id=0 ORDER BY sort ASC, id ASC");
$allMenus = db()->all("SELECT * FROM menus ORDER BY sort ASC, id ASC");

// 分组：顶级 + 子级
$byParent = [];
foreach ($allMenus as $m) $byParent[(int)$m['parent_id']][] = $m;
?>
<div class="grid grid-2" style="align-items:start">
  <div class="card">
    <h2><?= $editId?'编辑菜单':'新增菜单' ?></h2>
    <form method="post">
      <?= Auth::csrfField() ?><input type="hidden" name="act" value="save"><input type="hidden" name="id" value="<?= (int)$editing['id'] ?>">
      <div class="form-row"><label>名称 <span class="req">*</span></label><input type="text" name="name" value="<?= e($editing['name']) ?>" required placeholder="如：首页、关于我们"></div>
      <div class="form-row"><label>链接地址</label>
        <input type="text" name="url" value="<?= e($editing['url']) ?>" placeholder="留空=首页；内部如 category/default.html；外部如 https://...">
        <div style="color:#9ca3af;font-size:12px;margin-top:4px;line-height:1.6">
          内部路径相对站点根，例如：<code>category/default.html</code>、<code>article/xxx.html</code>、<code>page/about.html</code><br>
          外部链接需以 <code>http://</code> 或 <code>https://</code> 开头；留空表示首页。
        </div>
      </div>
      <div class="grid grid-2">
        <div class="form-row"><label>打开方式</label>
          <select name="target">
            <option value="_self" <?= $editing['target']==='_self'?'selected':'' ?>>当前窗口</option>
            <option value="_blank" <?= $editing['target']==='_blank'?'selected':'' ?>>新窗口</option>
          </select>
        </div>
        <div class="form-row"><label>排序</label><input type="number" name="sort" value="<?= (int)$editing['sort'] ?>"></div>
      </div>
      <div class="grid grid-2">
        <div class="form-row"><label>父级菜单</label>
          <select name="parent_id">
            <option value="0">无（顶级菜单）</option>
            <?php foreach ($topMenus as $m): if ((int)$m['id']===$editId) continue; ?>
              <option value="<?= $m['id'] ?>" <?= (int)$editing['parent_id']===(int)$m['id']?'selected':'' ?>><?= e($m['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-row"><label>状态</label>
          <select name="status">
            <option value="1" <?= $editing['status']?'selected':'' ?>>显示</option>
            <option value="0" <?= !$editing['status']?'selected':'' ?>>隐藏</option>
          </select>
        </div>
      </div>
      <button class="btn btn-primary" type="submit"><?= $editId?'更新':'添加' ?></button>
      <?php if ($editId): ?><a class="btn btn-ghost" href="menus.php">取消</a><?php endif; ?>
    </form>
  </div>

  <div class="card" style="padding:0">
    <div class="toolbar" style="padding:16px 16px 0;display:flex;justify-content:space-between;align-items:center">
      <h2 style="margin:0">菜单列表（<?= count($allMenus) ?>）</h2>
      <a class="btn-sm btn-success" href="generate.php">⚡ 生成静态</a>
    </div>
    <table>
      <thead><tr><th>名称</th><th>链接地址</th><th class="t-center">打开</th><th class="t-center">状态</th><th class="t-center">排序</th><th class="t-center">操作</th></tr></thead>
      <tbody>
      <?php if (empty($allMenus)): ?><tr><td colspan="6" class="t-center" style="padding:30px;color:#9ca3af">暂无菜单，左侧添加</td></tr><?php endif; ?>
      <?php
      // 渲染：先输出顶级，紧跟其子级
      $renderRow = function($m, $depth) {
          $prefix = $depth > 0 ? str_repeat('　', $depth) . '└ ' : '';
          $urlDisplay = $m['url']==='' ? '<span style="color:#9ca3af">首页</span>' : e(mb_substr($m['url'],0,40));
          if ($m['url'] !== '' && preg_match('#^https?://#i', $m['url'])) {
              $urlDisplay = '<a href="'.e($m['url']).'" target="_blank" rel="nofollow" style="color:#6b7280;font-size:12px">'.e(mb_substr($m['url'],0,30)).'…</a>';
          }
          ?>
        <tr>
          <td><?= $prefix.e($m['name']) ?></td>
          <td><?= $urlDisplay ?></td>
          <td class="t-center"><?= $m['target']==='_blank'?'新窗':'当前' ?></td>
          <td class="t-center"><span class="chip <?= $m['status']?'chip-on':'chip-off' ?>"><?= $m['status']?'显示':'隐藏' ?></span></td>
          <td class="t-center"><?= (int)$m['sort'] ?></td>
          <td class="t-center">
            <a class="btn-sm btn-primary" href="?edit=<?= $m['id'] ?>">编辑</a>
            <form method="post" data-delete="确定删除菜单 <?= e($m['name']) ?> 吗？<?= $m['parent_id']==0?'其子菜单也会被删除':'' ?>" style="display:inline"><?= Auth::csrfField() ?><input type="hidden" name="act" value="delete"><input type="hidden" name="id" value="<?= $m['id'] ?>"><button class="btn-sm btn-danger" type="submit">删除</button></form>
          </td>
        </tr>
      <?php
      };
      foreach ($byParent[0] ?? [] as $m) {
          $renderRow($m, 0);
          foreach ($byParent[(int)$m['id']] ?? [] as $child) {
              $renderRow($child, 1);
          }
      }
      ?>
      </tbody>
    </table>
  </div>
</div>
<?php admin_foot();
