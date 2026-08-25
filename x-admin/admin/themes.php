<?php
/** 主题管理 */
require_once __DIR__ . '/_init.php';
admin_head('主题管理');
show_flash();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = post('act','');
    if ($act === 'activate') {
        $slug = basename(post('slug',''));
        $dir = THEMES_PATH.'/'.$slug;
        if (!is_dir($dir) || !is_file($dir.'/manifest.php')) { flash('err','主题不存在'); redirect('themes.php'); }
        set_setting('theme', $slug);
        flash('ok','已切换主题为：'.$slug.'，请重新生成静态页');
        redirect('generate.php');
    }
    if ($act === 'delete') {
        $slug = basename(post('slug',''));
        if ($slug === DEFAULT_THEME || $slug === setting('theme',DEFAULT_THEME)) { flash('err','当前/默认主题不可删除'); redirect('themes.php'); }
        $dir = THEMES_PATH.'/'.$slug;
        if (is_dir($dir)) rrmdir($dir);
        flash('ok','主题已删除');
        redirect('themes.php');
    }
}

$cur = setting('theme', DEFAULT_THEME);
$themes = [];
if (is_dir(THEMES_PATH)) {
    foreach (scandir(THEMES_PATH) as $n) {
        if ($n[0]==='.') continue;
        $dir = THEMES_PATH.'/'.$n;
        if (!is_dir($dir) || !is_file($dir.'/manifest.php')) continue;
        $m = include $dir.'/manifest.php';
        $m['dir'] = $dir;
        $m['slug'] = $n;
        $themes[$n] = $m;
    }
}
?>
<?php if (empty($themes)): ?>
  <div class="card"><p style="color:#9ca3af;text-align:center;padding:30px">未发现任何主题，请将主题目录放入 <code>themes/</code></p></div>
<?php else: ?>
<div class="grid grid-2" style="grid-template-columns:repeat(auto-fill,minmax(380px,1fr))">
  <?php foreach ($themes as $slug => $m): ?>
    <div class="card" style="padding:0;overflow:hidden;border:2px solid <?= $slug===$cur?'var(--pri)':'var(--border)' ?>">
      <?php $shotFile = $m['screenshot'] ?? 'screenshot.png'; $shot = $m['dir'].'/'.$shotFile; if (is_file($shot)): ?>
        <div style="background:url('themes/<?= e($slug) ?>/<?= e($shotFile) ?>') center/cover;height:160px;background-color:#f3f4f6"></div>
      <?php else: ?>
        <div style="height:120px;background:linear-gradient(135deg,#6366f1,#a855f7);display:flex;align-items:center;justify-content:center;color:#fff;font-size:32px;font-weight:800"><?= e(strtoupper(substr($slug,0,2))) ?></div>
      <?php endif; ?>
      <div style="padding:16px">
        <div style="display:flex;justify-content:space-between;align-items:center">
          <h2 style="margin:0;font-size:16px"><?= e($m['name'] ?? $slug) ?> <?= $slug===$cur?'<span class="chip chip-pub">当前</span>':'' ?></h2>
          <span style="color:#9ca3af;font-size:12px">v<?= e($m['version'] ?? '1.0') ?></span>
        </div>
        <p style="color:#6b7280;font-size:13px;margin:8px 0 12px;min-height:36px"><?= e($m['description'] ?? '—') ?></p>
        <div style="display:flex;gap:6px">
          <?php if ($slug !== $cur): ?>
            <form method="post"><?= Auth::csrfField() ?><input type="hidden" name="act" value="activate"><input type="hidden" name="slug" value="<?= e($slug) ?>"><button class="btn-sm btn-primary" type="submit">启用</button></form>
          <?php endif; ?>
          <?php if ($slug !== DEFAULT_THEME && $slug !== $cur): ?>
            <form method="post" data-confirm="确定删除主题 <?= e($slug) ?> 吗？"><?= Auth::csrfField() ?><input type="hidden" name="act" value="delete"><input type="hidden" name="slug" value="<?= e($slug) ?>"><button class="btn-sm btn-danger" type="submit">删除</button></form>
          <?php endif; ?>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<div class="card" style="margin-top:20px">
  <h2>主题开发说明</h2>
  <p style="color:#6b7280;font-size:13px;line-height:1.8">
    主题目录位于 <code>themes/</code>。每个主题需包含：<br>
    <code>manifest.php</code>（主题描述）、<code>header.php</code>、<code>footer.php</code>、<code>index.php</code>（首页）、<code>article.php</code>（文章）、<code>category.php</code>（分类）、<code>tag.php</code>（标签）、<code>page.php</code>（单页）、<code>style.css</code>。<br>
    模板可用变量：<code>$site $nav $items $item $t</code>（辅助类，方法：<code>article()/category()/tag()/page()/home()/pager()/asset()</code>）。
  </p>
</div>
<?php admin_foot();
