# 05 - 后台管理模块 (admin/)

## 5.1 模块入口：_init.php

每个后台页面（除 login/install 等极少数例外）都第一行执行：

```php
require __DIR__ . '/../config.php';
require __DIR__ . '/_init.php';
```

`_init.php` 是后台事实上的统一入口，负责以下职责：

### 5.1.1 依赖加载与环境装配

```php
// _init.php
require SYSTEM_PATH . '/bootstrap.php';
```

- `DEBUG_MODE=false` 时设置 `error_reporting(0)` 并注册全局异常 handler 写入 `DATA_PATH/error.log`；
- session 按 `SESSION_NAME` 启动，cookie `httponly + HTTPS secure + SameSite=Strict`；
- 首次 `db()` / `hook()` / `setting()` 惰性建立 PDO、加载启用插件、读取 settings 全局缓存。

### 5.1.2 鉴权 + 自动 CSRF

```php
Auth::requireLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Auth::csrfGuard();
}
```

- AJAX 请求校验失败：`json_out(['ok'=>0,'msg'=>'CSRF Token 已过期'], 419)`，前端 JS 据此轮询 `api/csrf.php` 刷新；
- 普通表单校验失败：`flash('err', '页面停留过久，请重试'); redirect(Auth::backUrl())`；永远不白屏。

### 5.1.3 全局当前用户

```php
$CURRENT_USER = Auth::user();
if (empty($CURRENT_USER) || (int)$CURRENT_USER['status'] !== 1) {
    Auth::logout();
    redirect('./login.php');
}
```

editor 角色的页面在具体业务处额外比对 `$CURRENT_USER['id'] == content.author_id`。

### 5.1.4 后台菜单数组 admin_menu()

`_init.php` 构建 `$admin_menu` 共 12 项，并提供 `is_active($name)` 高亮与 `admin_head($title)` / `admin_foot()` 模板渲染函数。

```
1. 仪表盘   index.php
2. 文章     articles.php  子：article-edit.php
3. 单页     pages.php     子：page-edit.php
4. 分类     categories.php
5. 标签     tags.php
6. 导航菜单 menus.php
7. 友情链接 links.php
8. 文件上传 uploads.php
9. 主题     themes.php
10.插件     plugins.php
11.数据库   database.php  子：db-download.php / db-delete.php
12.系统设置 settings.php
```

### 5.1.5 admin_head() 后台整体框架

`admin_head($title)` 输出完整 HTML 头 + 侧边栏 + 顶栏：

- Sidebar 侧边栏菜单：遍历 `$admin_menu`，若 `basename($_SERVER['PHP_SELF'])` 匹配主项或子项则高亮；
- 草稿徽章：在「文章」菜单右侧显示红色数字徽章 `db()->count('contents','status=?',['draft'])`；
- 快捷「⚡ 生成」按钮：顶栏常驻，点击即 POST `generate.php` 直接 `generateAll()` 并显示 log；
- Topbar 顶栏：依次显示 `$CURRENT_USER.nickname`、「查看站点」新窗口跳 `SITE_URL`、「帮助」跳 `help.php`、「⚡ 生成」、「退出」(POST logout.php)。

### 5.1.6 admin_foot() 与 show_flash()

- `admin_foot()`：输出 `</main></body>`，引入 `admin.js`（Markdown 编辑器、标签输入、上传、轮询 CSRF、批量删除 confirm 等）；
- `show_flash()`：从 `$_SESSION['_flash']` 取出所有消息渲染 `<div class="alert alert-success/danger">`，取后立即 unset。

---

## 5.2 页面清单

### 24 个功能页面

1. `install.php`：首次安装；校验 DB_FILE 可写 → 读 `schema.sql` 建 9 张表 → 默认管理员 bcrypt → 默认 settings → 默认分类「默认分类」→ 示例文章 → 友情链接 → 菜单 → 首次 `generateAll()` → 重定向 login。

2. `login.php`：登录页；用户名 + 密码表单；CSRF 保护 + `Auth::loginThrottle()` 5 分钟 5 次防爆破；成功 302 至 `backUrl`。

3. `logout.php`：调用 `Auth::logout()` → 302 至 `login.php`。

4. `index.php`：仪表盘；草稿数 / 已发布 / 分类 / 标签 / 友链 5 张卡片统计 + 6 个快捷入口按钮（写文章/单页/分类/标签/主题/生成）。

5. `articles.php`：文章列表；筛选 `status` 下拉 / `category_id` 下拉 / `keywords` LIKE title + content_md / 分页；表格行提供「编辑 / 复制 / 删除」入口；顶部批量操作（发布 / 草稿 / 删除）。

6. `article-edit.php`：新增 / 编辑 / 复制；POST 处理流程如下：
   ```
   a. 读取 GET id/edit/copy → 查旧行 → 记录 $oldSlug / $oldCat / $oldTags
   b. 标题必填 / trim
   c. $slug = make_slug(gp('slug') ?: title, $id)
      → hook()->filter('slug.make', $slug, title, $id)
      → 循环 while (重复) $slug .= '-2' / '-3'
   d. $content_md = gp('content_md')
      $content_html = md_to_html($content_md)
      $excerpt = 有手工填写则取之，否则 excerpt($content_html, 260)
   e. 组装 $data = [title,slug,...,status,cover,author_id,seo_*]
      hook()->fire('content.save', [$id, &$data])  // 插件按引用改
   f. id 存在 → db()->update；否则 db()->insert，拿到 $newId
   g. 标签重建：先 DELETE content_tags WHERE content_id=$newId
      再 foreach POST tag_ids 批量 insert
   h. 增量生成：(new StaticGenerator)
      ->generateContent($newId, $oldSlug, $oldCat, $oldTags)
   i. flash('ok','保存成功'); 302 回 article-edit.php?id=$newId (PRG)
   ```

7. `article-delete.php`：查行 → `StaticGenerator::deleteContent($row)` 删除静态文件并重建受影响列表 → DB 删 content_tags + contents → 回 articles.php。

8. `pages.php`：单页列表；同 articles.php，仅 `type='page'`。

9. `page-edit.php`：单页新增/编辑；同 article-edit，但 `type=page` 且无分类/标签字段。

10. `categories.php`：分类 CRUD；slug 自动 `make_slug(name)` + 重名循环 `-2`；表格树形显示父子；保存后调用 `generateCategories()` + 首页 + 站点文件。

11. `tags.php`：标签 CRUD；slug 自动去重。

12. `menus.php`：导航菜单新增/编辑/删除；保存时三项安全校验：外链仅允许 `https?://`，内部路径不能包含 `..`，父级不能选自己或其子；保存/删除后都 `generateAll()` 因为菜单在每页 header。

13. `links.php`：友情链接 CRUD；协议白名单仅 http/https；保存/删除后都 `generateAll()`（footer 每页都渲染友链）。

14. `uploads.php`：上传文件列表浏览；按月份分组；支持按 mime 筛选；点击可复制 URL / 插入编辑器。

15. `themes.php`：扫描主题目录 `manifest.php + screenshot.jpg` 显示卡片网格；点击「激活」`set_setting('theme', $dir)` → `generateAll()`。

16. `plugins.php`：扫描所有插件 manifest + 显示启用状态；开关切换写 `enabled_plugins` JSON；写入后立刻 `hook()->loadPlugins()` 让新插件当前请求立即生效；接着 `generateAll()`（因为插件可能挂载 static.html 过滤器）。

17. `database.php`：数据概览（9 张表行数 / DB 文件大小 size_h）+ 一键 `generateAll()` 按钮 + 数据库备份入口（db-download.php）。

18. `db-download.php`：`requireLogin + csrfGuard`；读取 `DB_FILE` 二进制，`Content-Type: application/octet-stream`，`Content-Disposition: attachment; filename="xadmin-YYYYMMDD-HHMMSS.db"`。

19. `db-delete.php`：POST 二次确认；按顺序 DELETE content_tags → contents → tags → categories → links → menus → uploads → settings → users（保留表结构，不删 db 文件本身）；完成后重新 seed 默认管理员 + settings + 示例数据 + `generateAll()`。

20. `settings.php`：11 项设置项（site_title / site_description / site_keywords / site_url / site_icp / site_footer / theme / posts_per_page / admin_email / site_status）→ POST 写 settings 表；保存后 `generateAll()`。

21. `generate.php`：专门的全量生成页面；`(new StaticGenerator())->generateAll()` 返回 `$log + $errors` 按行 `<pre>` 展示。

22. `help.php`：版本信息 XA_VERSION / 当前主题 / 已启用插件清单 / 常量（ROOT/WEB/SYSTEM/ADMIN/DATA/THEMES/PLUGINS/CONTENT/UPLOADS_PATH）展示 / 目录结构说明 / 帮助链接（项目仓库 / Issue / 文档）。

### 4 个 API

所有接口位于 `admin/api/*.php`，统一：

```php
require __DIR__ . '/../../config.php';
require __DIR__ . '/../_init.php';      // requireLogin + 自动 CSRF
// 业务...
json_out([...]);
```

1. `api/csrf.php`：GET 返回 `{token: Auth::csrfToken(), expire: CSRF_EXPIRE}`；编辑器定时刷新 token。
2. `api/tag.php`：GET `?q=关键词` 搜索建议；POST `action=create&name=新标签` 即时新增；均返回 JSON 数组或对象。
3. `api/upload.php`：核心上传接口；完整校验：
   - 登录 + CSRF；
   - 扩展名白名单（图片 7：jpg/jpeg/png/gif/webp/svg/bmp/ico；文件 19：zip/rar/7z/tar/gz/pdf/doc/docx/xls/xlsx/ppt/pptx/txt/md/csv/json/xml/epub/mobi）；
   - 20MB 上限；
   - `finfo` 真 MIME 验证；SVG 特殊豁免并扫描 `<script>` / `<!ENTITY` 拒绝；
   - 按 `uploads/YYYY/MM` 分目录；文件名 `YmdHis-随机6字节.扩展名`；
   - 写入 uploads 表；返回 JSON `{ok, url, path, name, size, mime}`。
4. `api/preview.php`：POST 读 `md` 字段 → `md_to_html` → 返回 JSON `{ok, html}` 供编辑器预览。

---

## 5.3 数据流模式（后台统一）

```text
 页面顶部 require _init.php
   └─ require config + bootstrap
   └─ Auth::requireLogin
   └─ POST 自动 csrfGuard（鉴权通过后）
   └─ $CURRENT_USER 全局
   └─ 定义 admin_menu / is_active / admin_head / admin_foot / show_flash
       │
       ▼
 POST 提交 → 校验参数（必填/格式/唯一性）→ 校验 CSRF（_init 已自动完成）
       │
       ▼
 db()->insert / update / delete (+ 中间表重建，如 content_tags)
       │
       ▼
 根据变更影响范围选择生成级别：
 ┌─────────────────────────────────────────────────────────────────────┐
 │ 单篇文章 / 页面   → generateContent(id, oldSlug, oldCat, oldTags)   │
 │  （智能增量：详情 + 新旧分类 + 新旧标签 + 首页 + 上一篇/下一篇       │
 │    + sitemap / rss / search-index）                                 │
 │                                                                     │
 │ 分类 / 标签      → generateCategories(onlyId) / generateTags()      │
 │                   局部重建，外加 generateIndex                      │
 │                                                                     │
 │ 菜单 / 友链 / 主题 / 插件 / 设置                                    │
 │                   → generateAll()  全量（出现在每页头尾）           │
 │                                                                     │
 │ 删除              → deleteContent(row)                              │
 │                   删除文件 + 重建受影响列表 + 站点文件               │
 └─────────────────────────────────────────────────────────────────────┘
       │
       ▼
 flash('ok' | 'err', $message) + redirect（PRG 模式：避免刷新重提交）
       │
       ▼
 展示页面骨架：admin_head($title) → show_flash() → 表格 / 表单 → admin_foot()
```

### 代码模板：以 categories.php 新增为例

```php
<?php
// admin/categories.php
require __DIR__ . '/../config.php';
require __DIR__ . '/_init.php';

$list = db()->all("SELECT * FROM categories ORDER BY sort ASC, id ASC");

// ----------------------- POST：新增分类 -----------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && gp('action') === 'new') {
    $name = trim(gp('name', ''));
    if ($name === '') { flash('err','名称必填'); redirect('categories.php'); }

    $slug = make_slug(gp('slug','') ?: $name);
    for ($i = 2; db()->count('categories','slug = ?',[$slug]) > 0; $i++) {
        $slug .= '-' . $i;
    }
    $parent = max(0, (int)gp('parent_id',0));
    if ($parent && !db()->count('categories','id=?',[$parent])) $parent = 0;

    db()->insert('categories', [
        'name'        => $name,
        'slug'        => $slug,
        'description' => trim(gp('description','')),
        'parent_id'   => $parent,
        'sort'        => (int)gp('sort',0),
    ]);

    // 生成级别：分类改动 → 局部重建所有分类归档 + 首页 + 站点文件
    $gen = new StaticGenerator();
    $gen->generateCategories();
    $gen->generateIndex();
    $gen->generateSitemap();
    $gen->generateRobots();
    $gen->generateSearchIndex();

    flash('ok','分类「'.$name.'」创建成功');
    redirect('categories.php');   // PRG：302 回 GET 列表页
}

admin_head('分类管理');
show_flash();
?>
<section class="card">
  <h3>新增分类</h3>
  <form method="post">
    <?= Auth::csrfField() ?>
    <input type="hidden" name="action" value="new">
    <label>名称 <input name="name" required></label>
    <label>别名 <input name="slug" placeholder="留空自动生成"></label>
    <button type="submit">添加</button>
  </form>
</section>
<?php admin_foot(); ?>
```

### 生成级别速查表

| 操作对象     | 典型动作                    | 生成级别                                            | 原因                                              |
|--------------|-----------------------------|-----------------------------------------------------|---------------------------------------------------|
| 文章 / 页面  | 新增 / 编辑 / 复制          | `generateContent(id, oldSlug, oldCat, oldTags)`      | 智能增量                                          |
| 文章 / 页面  | 删除                        | `deleteContent(row)`                                | 删除文件 + 重算分页                              |
| 分类         | 新增 / 编辑 / 删除 / 改slug| `generateCategories(onlyId) + generateIndex + 站点文件` | 首页/搜索/菜单回退                         |
| 标签         | 新增 / 编辑 / 删除          | `generateTags(onlyId) + generateIndex + 站点文件`   | 同上                                              |
| 导航菜单     | 任何改动                    | `generateAll()`                                     | header 在每页                                    |
| 友情链接     | 任何改动                    | `generateAll()`                                     | footer 在每页                                    |
| 主题         | 激活切换                    | `generateAll()`                                     | 所有模板文件换源                                  |
| 插件         | 启用 / 停用                 | `generateAll()`                                     | 插件可能挂载 static.html 过滤器                   |
| 系统设置     | 任何改动                    | `generateAll()`                                     | site_title / site_url 写入每页 meta              |
| 生成按钮 ⚡  | 用户主动                    | `generateAll()`                                     | 保证全站最新                                      |

统一约定：任何改动 DB 但漏调用对应生成的 bug，都定位为页面级缺陷，由对应 POST 末尾补 `$gen->xxx()`；核心 Generator 不做隐式触发写入，以免 CLI/CI 调用时写入两次。
