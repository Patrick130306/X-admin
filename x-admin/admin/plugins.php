<?php
/** 插件管理 */
require_once __DIR__ . '/_init.php';
admin_head('插件管理');
show_flash();

$enabled = json_decode(setting('enabled_plugins','[]') ?: '[]', true) ?: [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = post('act','');
    $name = basename(post('slug',''));
    if ($act === 'toggle') {
        $dir = PLUGINS_PATH.'/'.$name;
        if (!is_dir($dir) || !is_file($dir.'/plugin.php')) { flash('err','插件不存在'); redirect('plugins.php'); }
        if (in_array($name, $enabled)) {
            $enabled = array_values(array_diff($enabled, [$name]));
            flash('ok','已停用插件：'.$name);
        } else {
            $enabled[] = $name;
            flash('ok','已启用插件：'.$name);
        }
        $v = json_encode(array_values(array_unique($enabled)), JSON_UNESCAPED_UNICODE);
        set_setting('enabled_plugins', $v);
        redirect('plugins.php');
    }
    if ($act === 'delete') {
        $dir = PLUGINS_PATH.'/'.$name;
        if (is_dir($dir)) rrmdir($dir);
        $enabled = array_values(array_diff($enabled, [$name]));
        set_setting('enabled_plugins', json_encode($enabled, JSON_UNESCAPED_UNICODE));
        flash('ok','插件已删除');
        redirect('plugins.php');
    }
}

$all = hook()->scanPlugins();
?>
<?php if (empty($all)): ?>
  <div class="card"><p style="color:#9ca3af;text-align:center;padding:30px">未发现任何插件，请将插件目录放入 <code>plugins/</code></p></div>
<?php else: ?>
<div class="grid grid-2" style="grid-template-columns:repeat(auto-fill,minmax(360px,1fr))">
  <?php foreach ($all as $name => $m): $isOn = in_array($name, $enabled); ?>
    <div class="card" style="display:flex;flex-direction:column;gap:8px">
      <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:8px">
        <div>
          <h2 style="margin:0;font-size:16px"><?= e($m['name'] ?? $name) ?> <?= $isOn?'<span class="chip chip-on">已启用</span>':'<span class="chip chip-off">未启用</span>' ?></h2>
          <div style="color:#9ca3af;font-size:12px;margin-top:2px">目录：<code><?= e($name) ?></code> · v<?= e($m['version'] ?? '1.0') ?> · <?= e($m['author'] ?? '—') ?></div>
        </div>
      </div>
      <p style="color:#6b7280;font-size:13px;margin:4px 0 8px;min-height:32px"><?= e($m['description'] ?? '—') ?></p>
      <div style="display:flex;gap:6px;margin-top:auto">
        <form method="post"><?= Auth::csrfField() ?><input type="hidden" name="act" value="toggle"><input type="hidden" name="slug" value="<?= e($name) ?>">
          <button class="btn-sm <?= $isOn?'btn-warn':'btn-success' ?>" type="submit"><?= $isOn?'停用':'启用' ?></button>
        </form>
        <?php if (!$isOn): ?>
        <form method="post" data-confirm="确定删除插件 <?= e($name) ?> 吗？"><?= Auth::csrfField() ?><input type="hidden" name="act" value="delete"><input type="hidden" name="slug" value="<?= e($name) ?>"><button class="btn-sm btn-danger" type="submit">删除</button></form>
        <?php endif; ?>
      </div>
    </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<div class="card" style="margin-top:20px">
  <h2>插件开发说明</h2>
  <p style="color:#6b7280;font-size:13px;line-height:1.8">
    插件目录位于 <code>plugins/</code>，每个插件需含：<br>
    <code>manifest.php</code>（返回数组：name/version/author/description）、<code>plugin.php</code>（入口）。<br>
    通过 <code>xa_hook('钩子名', 回调)</code> 注册监听，内置钩子：<code>content.save / content.delete / static.before / static.after / user.login / admin.sidebar / theme.header / theme.footer / static.html</code>。
  </p>
</div>
<?php admin_foot();
