<?php
/** 部署与使用帮助 */
require_once __DIR__ . '/_init.php';
admin_head('部署帮助');
?>
<div class="card">
  <h2>快速开始</h2>
  <ol style="line-height:2;color:#374151;padding-left:22px">
    <li>上传整个项目目录到虚拟主机（或本地 PHP 环境）。<b>站点根目录</b>对外提供静态访问，PHP 代码位于 <code>x-admin/</code> 子目录。</li>
    <li>确保 <code>x-admin/data/</code> 与<b>站点根目录</b>可写（PHP 进程有权限）。</li>
    <li>访问 <code>/x-admin/admin/install.php</code> 完成安装（自动建库、写入默认数据）。</li>
    <li>使用默认账户 <code>admin / admin888</code> 登录后台，<b>立即在【系统设置】修改密码</b>。</li>
    <li>在【系统设置】填写站点 URL（指向站点根目录的对外访问地址，如 <code>https://example.com</code>）。</li>
    <li>撰写文章并保存 → 系统自动增量生成静态页 → 访问站点查看效果。</li>
  </ol>
</div>

<div class="card">
  <h2>动静分离部署说明</h2>
  <p style="color:#4b5563;line-height:1.8;font-size:13px">
    X-admin 的核心是<b>动静分离</b>：后台 <code>x-admin/admin/</code> 走 PHP，前端站点由<b>站点根目录</b>下的静态 HTML 直出，<b>不经过 PHP</b>。<br>
    静态文件结构：<code>index.html</code>（首页）、<code>article/{slug}.html</code>（文章）、<code>category/{slug}.html</code>（分类）、<code>tag/{slug}.html</code>（标签）、<code>page/{slug}.html</code>（单页）、<code>search.html</code>（搜索页）、<code>search-index.json</code>（搜索索引）、<code>sitemap.xml</code>、<code>rss.xml</code>、<code>robots.txt</code>。<br>
    上传文件保存在 <code>uploads/</code>，数据库与代码位于 <code>x-admin/</code> 子目录。
  </p>
  <h3 style="margin-top:18px">Apache</h3>
  <p style="color:#4b5563;font-size:13px">站点根目录已自带 <code>.htaccess</code>：设置默认首页、保护 <code>x-admin/data/</code> 等敏感文件。静态文件由根目录直出，无需额外配置即可在支持 mod_rewrite 的 Apache 主机上使用。</p>
  <h3>Nginx</h3>
  <p style="color:#4b5563;font-size:13px">将站点根 <code>/</code> 指向项目根目录，静态文件由根目录 <code>try_files</code> 命中；<code>/x-admin/admin/</code> 交给 PHP-FPM；禁止访问 <code>/x-admin/data/</code>、<code>/x-admin/system/</code>、<code>.db</code> 等敏感资源。</p>
  <h3 style="margin-top:18px">最简部署（无 Rewrite）</h3>
  <p style="color:#4b5563;font-size:13px">不支持伪静态的免费主机，直接将 web 根指向项目根目录，访问 <code>/index.html</code>、<code>/article/xxx.html</code>；后台通过 <code>/x-admin/admin/</code> 访问。</p>
</div>

<div class="card">
  <h2>安全清单</h2>
  <ul style="line-height:1.9;color:#374151;padding-left:22px;font-size:13px">
    <li>✅ 所有 SQL 使用 PDO 预处理语句（防 SQL 注入）</li>
    <li>✅ 密码使用 password_hash (bcrypt) 存储</li>
    <li>✅ 全站 CSRF Token 校验（表单 + AJAX）</li>
    <li>✅ HTML 输出统一 htmlspecialchars 转义</li>
    <li>✅ <code>data/</code> 目录禁止 web 访问（.htaccess + Nginx deny）</li>
    <li>✅ 登录失败限速（5 分钟 5 次）</li>
    <li>✅ 上传文件类型白名单 + 随机重命名</li>
    <li>✅ Markdown 渲染过滤 <code>javascript:</code> 等危险协议</li>
    <li>⚠ 生产环境务必将 <code>config.php</code> 中 <code>DEBUG_MODE</code> 设为 <code>false</code></li>
  </ul>
</div>

<div class="card">
  <h2>主题与插件开发</h2>
  <p style="color:#4b5563;font-size:13px;line-height:1.8">
    详见后台【主题管理】与【插件管理】页面底部的开发说明。<code>themes/default/</code> 与 <code>plugins/example/</code> 提供完整示例，复制修改即可。
  </p>
</div>
<?php admin_foot();
