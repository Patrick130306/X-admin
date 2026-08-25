<?php
/**
 * X-admin v0.1.6 安装脚本
 * 首次访问自动跳转至此。创建数据库表、写入默认数据、生成首个静态首页。
 */
require_once __DIR__ . '/../config.php';
require_once SYSTEM_PATH . '/bootstrap.php';

$installed = false;
try {
    if (file_exists(DB_FILE)) {
        $t = db()->val("SELECT name FROM sqlite_master WHERE type='table' AND name='users'");
        if ($t) $installed = true;
    }
} catch (Throwable $e) { /* 未安装 */ }

$done = false;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && (post('act') === 'install')) {
    try {
        if ($installed) throw new RuntimeException('系统已安装，如需重新安装请删除 data/xadmin.db。');
        // 连接（自动创建 db 文件）
        $pdo = Database::connect()->pdo();

        $schema = file_get_contents(SYSTEM_PATH . '/schema.sql');
        $pdo->exec($schema);

        // 默认管理员
        $hash = password_hash(DEFAULT_ADMIN_PASS, PASSWORD_BCRYPT);
        $pdo->prepare("INSERT INTO users (username,password,nickname,email,role,status,created_at) VALUES (?,?,?,?,?,?,?)")
            ->execute([DEFAULT_ADMIN_USER, $hash, '管理员', '', 'admin', 1, date('Y-m-d H:i:s')]);

        // 默认设置
        $defaults = [
            'site_title'       => 'X-admin 内容管理系统',
            'site_description'  => '基于 PHP + SQLite3 的轻量级动静分离 CMS',
            'site_keywords'     => 'X-admin,CMS,SQLite,PHP',
            'site_url'          => SITE_URL,
            'site_icp'          => '',
            'site_footer'       => 'Powered by X-admin v0.1.6 | MIT License',
            'theme'             => DEFAULT_THEME,
            'posts_per_page'    => '10',
            'admin_email'       => '',
            'enabled_plugins'   => '[]',
            'allow_register'    => '0',
            'comment_audit'     => '1',
            'site_status'       => '1', // 1开放 0关闭
        ];
        $st = $pdo->prepare("INSERT INTO settings (k,v) VALUES (?,?)");
        foreach ($defaults as $k => $v) $st->execute([$k, $v]);

        // 默认分类
        $pdo->prepare("INSERT INTO categories (name,slug,description,parent_id,sort,created_at) VALUES (?,?,?,?,?,?)")
            ->execute(['默认分类', 'default', '系统默认分类', 0, 0, date('Y-m-d H:i:s')]);

        // 示例文章
        $sample = "# 欢迎使用 X-admin\n\nX-admin 是一套基于 **PHP + SQLite3** 的轻量级内容管理系统。\n\n## 核心特性\n\n- 动静分离：后台动态管理，前端纯静态 HTML 直出\n- 极致轻量：单文件 SQLite 数据库，零配置上传即用\n- 模板化：原生 PHP 模板引擎，多主题切换\n- 插件化：钩子系统，功能可扩展\n- 开源免费：MIT 协议\n\n> 首次使用请在后台【系统设置】修改站点信息，并在【数据库管理】中生成静态首页。\n\n```php\necho 'Hello X-admin';\n```\n";
        $html = md_to_html($sample);
        $pdo->prepare("INSERT INTO contents (type,title,slug,excerpt,content_md,content_html,category_id,status,cover,author_id,views,sort,created_at,updated_at,published_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)")
            ->execute([
                'article', '欢迎使用 X-admin', 'welcome-to-xadmin',
                excerpt($html),
                $sample, $html, 1, 'published', '', 1, 0, 0,
                date('Y-m-d H:i:s'), date('Y-m-d H:i:s'), date('Y-m-d H:i:s')
            ]);

        // 默认友情链接
        $pdo->prepare("INSERT INTO links (name,url,description,sort,status,created_at) VALUES (?,?,?,?,?,?)")
            ->execute(['X-admin 官方', 'https://github.com/', 'X-admin 开源仓库', 0, 1, date('Y-m-d H:i:s')]);

        // 默认导航菜单（首页 + 默认分类）
        $nowMenu = date('Y-m-d H:i:s');
        $pdo->prepare("INSERT INTO menus (name,url,target,parent_id,sort,status,created_at) VALUES (?,?,?,?,?,?,?)")
            ->execute(['首页', '', '_self', 0, 0, 1, $nowMenu]);
        $pdo->prepare("INSERT INTO menus (name,url,target,parent_id,sort,status,created_at) VALUES (?,?,?,?,?,?,?)")
            ->execute(['默认分类', 'category/default.html', '_self', 0, 1, 1, $nowMenu]);

        // 生成首个静态首页
        try {
            (new StaticGenerator())->generateAll();
        } catch (Throwable $ge) { $error .= '静态首页生成跳过：' . $ge->getMessage(); }

        $done = true;
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<title>X-admin 安装向导</title>
<style>
*{box-sizing:border-box} body{font-family:-apple-system,"Microsoft YaHei",sans-serif;background:#f4f6f9;margin:0;padding:40px 16px;color:#333}
.wrap{max-width:640px;margin:0 auto;background:#fff;border-radius:12px;box-shadow:0 6px 24px rgba(0,0,0,.08);overflow:hidden}
.hd{background:linear-gradient(135deg,#4f46e5,#7c3aed);color:#fff;padding:28px 32px}
.hd h1{margin:0;font-size:24px} .hd p{margin:6px 0 0;opacity:.85;font-size:14px}
.bd{padding:28px 32px} .req{background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:16px;margin:16px 0;font-size:13px;color:#555}
.ok{background:#dcfce7;color:#166534;border-radius:8px;padding:14px;margin:16px 0}
.err{background:#fee2e2;color:#991b1b;border-radius:8px;padding:14px;margin:16px 0}
table{width:100%;border-collapse:collapse;font-size:14px} td,th{padding:8px 10px;border-bottom:1px solid #eef;border:1px solid #eef;text-align:left}
th{background:#f8fafc;width:40%}
.btn{display:inline-block;background:#4f46e5;color:#fff;padding:11px 28px;border-radius:8px;text-decoration:none;border:none;cursor:pointer;font-size:15px}
.btn:hover{background:#4338ca}
.foot{text-align:center;color:#999;font-size:12px;padding:16px 32px 28px}
code{background:#f1f5f9;padding:1px 6px;border-radius:4px}
</style>
</head>
<body>
<div class="wrap">
  <div class="hd"><h1>X-admin 安装向导</h1><p>版本 v<?php echo XA_VERSION; ?> · PHP + SQLite3 · MIT License</p></div>
  <div class="bd">
    <?php if ($installed && !$done): ?>
      <div class="req">系统已安装完成。如需重新安装，请删除 <code>data/xadmin.db</code> 后刷新本页。</div>
      <a class="btn" href="<?php echo ADMIN_URL; ?>/login.php">进入后台登录</a>
      <?php if ($error) echo '<div class="err">安装错误：' . e($error) . '</div>'; ?>
    <?php elseif ($done): ?>
      <div class="ok">安装成功！默认管理员账户：<strong><?php echo DEFAULT_ADMIN_USER; ?></strong>，初始密码：<strong><?php echo DEFAULT_ADMIN_PASS; ?></strong><br><span style="font-size:13px;color:#666">请登录后立即修改默认密码。</span></div>
      <a class="btn" href="<?php echo ADMIN_URL; ?>/login.php">立即登录后台</a>
      <?php if ($error) echo '<div class="err">' . e($error) . '</div>'; ?>
    <?php else: ?>
      <p>欢迎使用 X-admin。点击下方按钮完成安装（将创建数据库并写入默认数据）。</p>
      <?php if ($error) echo '<div class="err">安装错误：' . e($error) . '</div>'; ?>
      <div class="req">
        <table>
          <tr><th>PHP 版本</th><td><?php echo PHP_VERSION; ?> <?php echo version_compare(PHP_VERSION,'7.4.0','>=')?'✓':'✗ 需要 ≥7.4'; ?></td></tr>
          <tr><th>SQLite3 (PDO)</th><td><?php echo extension_loaded('pdo_sqlite')?'✓ 已启用':'✗ 未启用'; ?></td></tr>
          <tr><th>data 目录</th><td><?php echo is_writable(DATA_PATH) || (is_dir(DATA_PATH) ? is_writable(DATA_PATH) : @mkdir(DATA_PATH,0755,true)) ? '✓ 可写' : '✗ 不可写'; ?></td></tr>
          <tr><th>站点根目录</th><td><?php echo is_writable(CONTENT_PATH) ? '✓ 可写' : '✗ 不可写'; ?></td></tr>
          <tr><th>uploads 目录</th><td><?php echo is_writable(UPLOADS_PATH) || @mkdir(UPLOADS_PATH,0755,true) ? '✓ 可写' : '✗ 不可写'; ?></td></tr>
        </table>
      </div>
      <form method="post"><input type="hidden" name="act" value="install"><button class="btn" type="submit">开始安装</button></form>
    <?php endif; ?>
  </div>
  <div class="foot">X-admin v<?php echo XA_VERSION; ?> · 开源免费 MIT License</div>
</div>
</body>
</html>
