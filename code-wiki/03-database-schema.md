# 03 - 数据库设计（SQLite3）

## 总览说明

X-admin 选择 SQLite3 作为唯一数据库存储后端，所有数据保存于单一文件：

```
x-admin/data/xadmin.db
```

配合 `x-admin/data/.htaccess`（Apache）与 `nginx.conf.example`（Nginx）中的规则，HTTP 端无法直接下载该文件；同时 PHP 端所有读写都走 PDO 预处理。

设计约定：

1. 主键：9 张业务表全部采用 `INTEGER PRIMARY KEY AUTOINCREMENT` 自增主键；
2. 时间字段：统一使用 `TEXT` 类型，默认值 `DEFAULT (datetime('now','localtime'))`，格式 `YYYY-MM-DD HH:MM:SS`，与 `Asia/Shanghai` 时区对齐；
3. 索引：唯一键直接用表级 `UNIQUE`，普通查询键额外 `CREATE INDEX`；
4. 字符集：SQLite 默认 UTF-8，所有输入输出均 UTF-8；
5. 布尔/枚举：用 `INTEGER` 或 `TEXT CHECK(...)`，字符串 + 应用层校验双重保证。

---

## 3.1 users 表

存储后台登录用户。`role` 目前支持 `admin`（完整权限）与 `editor`（只能编辑自己的文章/页面，无系统设置/数据库权限）。

### DDL

```sql
CREATE TABLE IF NOT EXISTS users (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    username   TEXT    NOT NULL UNIQUE,
    password   TEXT    NOT NULL,
    nickname   TEXT    NOT NULL DEFAULT '',
    email      TEXT    NOT NULL DEFAULT '',
    role       TEXT    NOT NULL DEFAULT 'editor' CHECK(role IN ('admin','editor')),
    status     INTEGER NOT NULL DEFAULT 1,
    created_at TEXT    NOT NULL DEFAULT (datetime('now','localtime'))
);
```

### 字段说明表

| 字段         | 类型    | 默认值                                      | 约束                | 说明                                                   |
|--------------|---------|---------------------------------------------|---------------------|--------------------------------------------------------|
| `id`         | INTEGER |                                             | PK AUTOINCREMENT     | 自增用户 ID                                            |
| `username`   | TEXT    |                                             | NOT NULL UNIQUE      | 登录用户名；通常英数 3-32 位                           |
| `password`   | TEXT    |                                             | NOT NULL             | password_hash PASSWORD_DEFAULT bcrypt；禁止明文       |
| `nickname`   | TEXT    | `''`                                        | NOT NULL             | 后台展示用昵称                                         |
| `email`      | TEXT    | `''`                                        | NOT NULL             | 找回密码/告警邮箱                                      |
| `role`       | TEXT    | `'editor'`                                  | CHECK IN admin/editor| 角色枚举                                               |
| `status`     | INTEGER | `1`                                         | NOT NULL             | 1 启用 / 0 禁用；`Auth::login` 先校验                 |
| `created_at` | TEXT    | `datetime('now','localtime')`               | NOT NULL             | 创建时间                                               |

### 初始化数据

`install.php` 第一次安装时写入默认管理员：

```php
db()->insert('users', [
    'username' => DEFAULT_ADMIN_USER,
    'password' => password_hash(DEFAULT_ADMIN_PASS, PASSWORD_DEFAULT),
    'nickname' => '超级管理员',
    'email'    => ADMIN_EMAIL ?: 'admin@example.com',
    'role'     => 'admin',
    'status'   => 1,
]);
```

---

## 3.2 categories 表

分类支持二级树（`parent_id=0` 为顶级）。`slug` 唯一，对应 URL 段 `/category/<slug>.html`。

### DDL

```sql
CREATE TABLE IF NOT EXISTS categories (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    name        TEXT    NOT NULL,
    slug        TEXT    NOT NULL,
    description TEXT    NOT NULL DEFAULT '',
    parent_id   INTEGER NOT NULL DEFAULT 0,
    sort        INTEGER NOT NULL DEFAULT 0,
    created_at  TEXT    NOT NULL DEFAULT (datetime('now','localtime'))
);
CREATE UNIQUE INDEX IF NOT EXISTS idx_cat_slug   ON categories(slug);
CREATE        INDEX IF NOT EXISTS idx_cat_parent ON categories(parent_id);
```

### 字段说明表

| 字段          | 类型    | 默认值                        | 约束                   | 说明                                          |
|---------------|---------|-------------------------------|------------------------|-----------------------------------------------|
| `id`          | INTEGER |                               | PK AUTOINCREMENT       | 分类 ID                                       |
| `name`        | TEXT    |                               | NOT NULL               | 显示名                                        |
| `slug`        | TEXT    |                               | NOT NULL UNIQUE idx    | URL 别名                                      |
| `description` | TEXT    | `''`                          | NOT NULL               | 分类简介，可用于列表页顶部 SEO 描述          |
| `parent_id`   | INTEGER | `0`                           | NOT NULL + idx         | 0=顶级；其它指向 categories.id                |
| `sort`        | INTEGER | `0`                           | NOT NULL               | 小者在前；`sort ASC, id ASC`                 |
| `created_at`  | TEXT    | `datetime('now','localtime')` | NOT NULL               | 创建时间                                      |

### 初始化数据

`install.php` 默认插入一条：

```php
db()->insert('categories', [
    'name'=>'默认分类','slug'=>'default',
    'description'=>'安装默认创建','parent_id'=>0,'sort'=>0,
]);
```

---

## 3.3 tags 表

标签扁平结构，无层级；`slug` 作为 URL 段。

### DDL

```sql
CREATE TABLE IF NOT EXISTS tags (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    name       TEXT    NOT NULL,
    slug       TEXT    NOT NULL,
    created_at TEXT    NOT NULL DEFAULT (datetime('now','localtime'))
);
CREATE UNIQUE INDEX IF NOT EXISTS idx_tag_slug ON tags(slug);
```

### 字段说明表

| 字段         | 类型    | 默认值                        | 约束                 | 说明            |
|--------------|---------|-------------------------------|----------------------|-----------------|
| `id`         | INTEGER |                               | PK AUTOINCREMENT      | 标签 ID         |
| `name`       | TEXT    |                               | NOT NULL              | 显示名          |
| `slug`       | TEXT    |                               | NOT NULL UNIQUE idx   | URL 别名        |
| `created_at` | TEXT    | `datetime('now','localtime')` | NOT NULL              | 创建时间        |

---

## 3.4 contents 表

系统最核心的业务表，同时承载「文章 article」与「单页 page」两种内容（`type` 字段区分）。

### DDL

```sql
CREATE TABLE IF NOT EXISTS contents (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    type            TEXT    NOT NULL DEFAULT 'article' CHECK(type IN ('article','page')),
    title           TEXT    NOT NULL,
    slug            TEXT    NOT NULL,
    excerpt         TEXT    NOT NULL DEFAULT '',
    content_md      TEXT    NOT NULL DEFAULT '',
    content_html    TEXT    NOT NULL DEFAULT '',
    category_id     INTEGER NOT NULL DEFAULT 0,
    status          TEXT    NOT NULL DEFAULT 'draft' CHECK(status IN ('draft','published')),
    cover           TEXT    NOT NULL DEFAULT '',
    author_id       INTEGER NOT NULL DEFAULT 0,
    views           INTEGER NOT NULL DEFAULT 0,
    sort            INTEGER NOT NULL DEFAULT 0,
    template        TEXT    NOT NULL DEFAULT '',
    seo_title       TEXT    NOT NULL DEFAULT '',
    seo_keywords    TEXT    NOT NULL DEFAULT '',
    seo_description TEXT    NOT NULL DEFAULT '',
    created_at      TEXT    NOT NULL DEFAULT (datetime('now','localtime')),
    updated_at      TEXT    NOT NULL DEFAULT (datetime('now','localtime')),
    published_at    TEXT    NOT NULL DEFAULT (datetime('now','localtime'))
);
CREATE        INDEX IF NOT EXISTS idx_content_type   ON contents(type);
CREATE UNIQUE INDEX IF NOT EXISTS idx_content_slug   ON contents(slug);
CREATE        INDEX IF NOT EXISTS idx_content_cat    ON contents(category_id);
CREATE        INDEX IF NOT EXISTS idx_content_status ON contents(status);
```

### 字段说明表

| 字段              | 类型    | 默认值                        | 约束                                 | 说明                                                        |
|-------------------|---------|-------------------------------|--------------------------------------|-------------------------------------------------------------|
| `id`              | INTEGER |                               | PK AUTOINCREMENT                      | 内容 ID                                                     |
| `type`            | TEXT    | `'article'`                   | CHECK + idx_content_type             | 文章/单页                                                   |
| `title`           | TEXT    |                               | NOT NULL                             | 标题                                                        |
| `slug`            | TEXT    |                               | NOT NULL UNIQUE idx_content_slug     | URL 别名；冲突时后台自动追加 `-2/-3`                        |
| `excerpt`         | TEXT    | `''`                          | NOT NULL                             | 摘要；留空则由 `excerpt(content_html)` 自动生成             |
| `content_md`      | TEXT    | `''`                          | NOT NULL                             | 原始 Markdown；编辑器保存此值                               |
| `content_html`    | TEXT    | `''`                          | NOT NULL                             | 渲染后 HTML；静态生成直接取此值输出                         |
| `category_id`     | INTEGER | `0`                           | idx_content_cat                      | 分类 ID；page 型恒为 0                                      |
| `status`          | TEXT    | `'draft'`                     | CHECK + idx_content_status           | draft/published；静态生成只取 published                     |
| `cover`           | TEXT    | `''`                          | NOT NULL                             | 封面图 URL；相对路径或绝对 URL                              |
| `author_id`       | INTEGER | `0`                           | NOT NULL                             | 作者（users.id）                                            |
| `views`           | INTEGER | `0`                           | NOT NULL                             | 查看计数；静态站可由 JS 异步上报                            |
| `sort`            | INTEGER | `0`                           | NOT NULL                             | 排序权重                                                    |
| `template`        | TEXT    | `''`                          | NOT NULL                             | 自定义模板名，可强制渲染特定模板                            |
| `seo_title`       | TEXT    | `''`                          | NOT NULL                             | SEO Title，留空则回退至 title                               |
| `seo_keywords`    | TEXT    | `''`                          | NOT NULL                             | SEO Keywords                                                |
| `seo_description` | TEXT    | `''`                          | NOT NULL                             | SEO Description，留空回退 excerpt                           |
| `created_at`      | TEXT    | `datetime('now','localtime')` | NOT NULL                             | 创建时间                                                    |
| `updated_at`      | TEXT    | `datetime('now','localtime')` | NOT NULL                             | 每次 update 手动刷新；用于 sitemap `<lastmod>`              |
| `published_at`    | TEXT    | `datetime('now','localtime')` | NOT NULL                             | 首次由草稿切 published 的时间；默认排序按它倒序             |

---

## 3.5 content_tags 多对多关联表

文章与标签的中间表。文章删除时通过应用层显式删除关联。

### DDL

```sql
CREATE TABLE IF NOT EXISTS content_tags (
    content_id INTEGER NOT NULL,
    tag_id     INTEGER NOT NULL,
    PRIMARY KEY (content_id, tag_id)
);
CREATE INDEX IF NOT EXISTS idx_ct_tag ON content_tags(tag_id);
```

### 字段说明表

| 字段         | 类型    | 约束                       | 说明                                                             |
|--------------|---------|----------------------------|------------------------------------------------------------------|
| `content_id` | INTEGER | PK 左半 + contents.id 语义 | 内容 ID；应用层要求文章存在                                       |
| `tag_id`     | INTEGER | PK 右半 + idx_ct_tag       | 标签 ID；便于反查一篇文章下的所有标签                             |

### 典型写操作

```php
// 保存文章后重建关联：先删旧，再批量插新
db()->delete('content_tags', 'content_id = ?', [$contentId]);
foreach ($tagIds as $tid) {
    db()->insert('content_tags', ['content_id'=>$contentId, 'tag_id'=>(int)$tid]);
}
```

---

## 3.6 links 友情链接表

首页 footer 或友情链接版块展示；`status=0` 隐藏。

### DDL

```sql
CREATE TABLE IF NOT EXISTS links (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    name        TEXT    NOT NULL,
    url         TEXT    NOT NULL,
    description TEXT    NOT NULL DEFAULT '',
    sort        INTEGER NOT NULL DEFAULT 0,
    status      INTEGER NOT NULL DEFAULT 1,
    logo        TEXT    NOT NULL DEFAULT '',
    created_at  TEXT    NOT NULL DEFAULT (datetime('now','localtime'))
);
```

### 字段说明表

| 字段          | 类型    | 默认值                        | 约束             | 说明                                        |
|---------------|---------|-------------------------------|------------------|---------------------------------------------|
| `id`          | INTEGER |                               | PK AUTOINCREMENT |                                             |
| `name`        | TEXT    |                               | NOT NULL         | 显示名                                      |
| `url`         | TEXT    |                               | NOT NULL         | 地址；保存层白名单仅允许 `http/https`       |
| `description` | TEXT    | `''`                          | NOT NULL         | 简介/悬停 title                             |
| `sort`        | INTEGER | `0`                           | NOT NULL         | 排序                                        |
| `status`      | INTEGER | `1`                           | NOT NULL         | 1 显示 0 隐藏                               |
| `logo`        | TEXT    | `''`                          | NOT NULL         | 站点 LOGO 图片地址                          |
| `created_at`  | TEXT    | `datetime('now','localtime')` | NOT NULL         | 创建时间                                    |

### 初始化数据

```php
db()->insert('links', [
    'name'=>'X-admin 官网','url'=>'https://github.com/x-admin/x-admin',
    'description'=>'项目仓库','sort'=>0,'status'=>1,
]);
db()->insert('links', [
    'name'=>'PHP 官方','url'=>'https://www.php.net/',
    'description'=>'PHP 文档','sort'=>1,'status'=>1,
]);
```

友情链接保存/删除后都会调用 `generateAll()`，因为 footer 每页都渲染友链。

---

## 3.7 menus 导航菜单表

支持自关联二级菜单，写入 StaticGenerator 的 `$this->nav`，每页 header 都使用，因此任何变更都需 `generateAll()`。

### DDL

```sql
CREATE TABLE IF NOT EXISTS menus (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    name       TEXT    NOT NULL,
    url        TEXT    NOT NULL DEFAULT '',
    target     TEXT    NOT NULL DEFAULT '_self' CHECK(target IN ('_self','_blank')),
    parent_id  INTEGER NOT NULL DEFAULT 0,
    sort       INTEGER NOT NULL DEFAULT 0,
    status     INTEGER NOT NULL DEFAULT 1,
    created_at TEXT    NOT NULL DEFAULT (datetime('now','localtime'))
);
CREATE INDEX IF NOT EXISTS idx_menu_parent ON menus(parent_id);
CREATE INDEX IF NOT EXISTS idx_menu_status ON menus(status);
```

### 字段说明表

| 字段        | 类型    | 默认值                        | 约束                                    | 说明                                                                        |
|-------------|---------|-------------------------------|-----------------------------------------|-----------------------------------------------------------------------------|
| `id`        | INTEGER |                               | PK AUTOINCREMENT                        |                                                                             |
| `name`      | TEXT    |                               | NOT NULL                                | 显示文字                                                                    |
| `url`       | TEXT    | `''`                          | NOT NULL                                | `''` 表示首页；内部路径 `/category/php`；外部必须 `https?://` 开头          |
| `target`    | TEXT    | `'_self'`                     | CHECK IN _self/_blank                   | 是否新窗口                                                                  |
| `parent_id` | INTEGER | `0`                           | NOT NULL + idx                          | 0=顶级；禁止「父级 = 自身 ID」或其子                                        |
| `sort`      | INTEGER | `0`                           | NOT NULL                                |                                                                             |
| `status`    | INTEGER | `1`                           | NOT NULL + idx                          | 1 显示 0 隐藏                                                               |
| `created_at`| TEXT    | `datetime('now','localtime')` | NOT NULL                                |                                                                             |

### 初始化数据

```php
db()->insert('menus', ['name'=>'首页','url'=>'','target'=>'_self','parent_id'=>0,'sort'=>0,'status'=>1]);
db()->insert('menus', ['name'=>'分类','url'=>'/category/default','target'=>'_self','parent_id'=>0,'sort'=>1,'status'=>1]);
```

---

## 3.8 settings 键值表

全局设置表。主键是字符串 `k`，值是 `v`（TEXT，必要时 JSON 编码）。配合 `setting()` 全局静态缓存。

### DDL

```sql
CREATE TABLE IF NOT EXISTS settings (
    k TEXT PRIMARY KEY,
    v TEXT NOT NULL DEFAULT ''
);
```

### 存储键一览（含默认）

| 键名                | 默认值                                     | 说明                                                    |
|---------------------|--------------------------------------------|---------------------------------------------------------|
| `site_title`        | `'X-admin 站点'`                           | 站点名称；`<title>` 前缀                                |
| `site_description`  | `'X-admin 动静分离 CMS'`                   | 站点描述；首页 meta description                         |
| `site_keywords`     | `'cms,php,sqlite,static'`                  | 站点关键词                                              |
| `site_url`          | `SITE_URL`（config.php）                   | 生成 sitemap/rss 里的绝对地址基准                       |
| `site_icp`          | `''`                                       | 页脚 ICP 备案号                                         |
| `site_footer`       | `'© 2026 X-admin'`                         | 页脚版权 HTML                                           |
| `theme`             | `DEFAULT_THEME` → `'default'`              | 当前主题                                                |
| `posts_per_page`    | `'10'`                                     | 首页/分类/标签 每页条数                                 |
| `admin_email`       | `ADMIN_EMAIL`                              | 管理员通知邮箱                                          |
| `enabled_plugins`   | `'[]'`（JSON 数组字符串）                  | 已启用插件目录数组，如 `["example","auto-slug"]`        |
| `allow_register`    | `'0'`                                      | 1=允许自助注册（预留）；0=关闭                          |
| `comment_audit`     | `'1'`                                      | 预留：评论是否审核                                      |
| `site_status`       | `'1'`                                      | 1=正常；0=维护模式                                      |

### 首次初始化写入（install.php 片段）

```php
$defaults = [
    'site_title'       => 'X-admin 站点',
    'site_description' => 'X-admin 动静分离 CMS',
    'site_keywords'    => 'cms,php,sqlite,static',
    'site_url'         => SITE_URL,
    'site_icp'         => '',
    'site_footer'      => '© 2026 X-admin',
    'theme'            => DEFAULT_THEME,
    'posts_per_page'   => '10',
    'admin_email'      => ADMIN_EMAIL,
    'enabled_plugins'  => '[]',
    'allow_register'   => '0',
    'comment_audit'    => '1',
    'site_status'      => '1',
];
foreach ($defaults as $k => $v) {
    db()->exec("INSERT OR REPLACE INTO settings(k,v) VALUES(?,?)", [$k, $v]);
}
```

---

## 3.9 uploads 文件记录表

所有通过 `admin/api/upload.php` 上传的文件都登记一条记录，方便后台浏览、插入编辑器。

### DDL

```sql
CREATE TABLE IF NOT EXISTS uploads (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    name       TEXT    NOT NULL,
    path       TEXT    NOT NULL,
    mime       TEXT    NOT NULL DEFAULT 'application/octet-stream',
    size       INTEGER NOT NULL DEFAULT 0,
    created_at TEXT    NOT NULL DEFAULT (datetime('now','localtime'))
);
```

### 字段说明表

| 字段         | 类型    | 默认值                        | 约束             | 说明                                                           |
|--------------|---------|-------------------------------|------------------|----------------------------------------------------------------|
| `id`         | INTEGER |                               | PK AUTOINCREMENT |                                                                |
| `name`       | TEXT    |                               | NOT NULL         | 原始文件名（用户上传时的本地名）                               |
| `path`       | TEXT    |                               | NOT NULL         | 相对站点根路径，如 `uploads/2026/08/20260828100000-abc123.jpg` |
| `mime`       | TEXT    | `'application/octet-stream'`  | NOT NULL         | `finfo_file` 真实验证后的 MIME                                 |
| `size`       | INTEGER | `0`                           | NOT NULL         | 字节数；单文件上限 20MB                                       |
| `created_at` | TEXT    | `datetime('now','localtime')` | NOT NULL         |                                                                |

### 成功上传后的写入（upload.php 片段）

```php
db()->insert('uploads', [
    'name' => $originalName,
    'path' => $relPath,
    'mime' => $mime,
    'size' => $size,
]);
json_out([
    'ok'   => 1,
    'url'  => SITE_URL . '/' . $relPath,
    'path' => $relPath,
    'name' => $originalName,
    'size' => $size,
    'mime' => $mime,
]);
```

---

## 3.10 ER 关系图（ASCII）

```text
+------------------+             +------------------+            +------------------+
|      users       |             |   categories     |            |       tags       |
|------------------|             |------------------|            |------------------|
| PK  id           |             | PK  id           |            | PK  id           |
|     username UK  |             |     slug  UK     |            |     slug  UK     |
|     password     |             |     parent_id    |            +--------+---------+
|     role/status  |             +--------+---------+                     |
+--------+---------+                      |                               |
         |  author_id 1:N                 | category_id 1:N               | (N-N)
         |                                ▼                               |
         |              +------------------------------------+            |
         |              |             contents               |            |
         |              |------------------------------------|            |
         +────── FK ────┤ PK  id                             |            |
                        |     type (article/page)            |            |
                        |     slug  UK                       |            |
                        | FK  category_id ───────────────────┘            |
                        |     status       (draft/published)              |
                        |     ...                                         |
                        +---------+---------------------------------------+
                                  |
                                  | N (通过中间表)
                                  ▼
                    +------------------------------+
                    |        content_tags          |
                    |------------------------------|
                    | PK,FK content_id             |
                    | PK,FK tag_id  ───────────────┘
                    +------------------------------+

+------------------+   +------------------+   +------------------+  +------------------+
|      menus       |   |      links       |   |    settings      |  |     uploads      |
|  自关联 parent   |   |  友情链接独立表   |   |  全局 KV 表       |  |  文件台账独立表   |
+------------------+   +------------------+   +------------------+  +------------------+
```

### 关系文字归纳

| 左表         | 关系   | 右表         | 外键 / 中间表                     | 说明                                                |
|--------------|--------|--------------|-----------------------------------|-----------------------------------------------------|
| `users`      | 1 ↔ N  | `contents`   | `contents.author_id`              | 一位作者可写多篇；editor 角色仅改自己的 author_id   |
| `categories` | 1 ↔ N  | `contents`   | `contents.category_id`            | 一个分类下多篇文章；page 型 category_id=0           |
| `contents`   | N ↔ N  | `tags`       | `content_tags(content_id,tag_id)` | 一篇文章多标签；一标签多文章                        |
| `menus`      | 1 ↔ N  | `menus`      | `menus.parent_id`                 | 二级自关联树                                        |
| `settings`   | 独立   | -            | -                                 | 全局 KV，无外键                                     |
| `links`      | 独立   | -            | -                                 | 友情链接独立使用于 footer                           |
| `uploads`    | 独立   | -            | -                                 | 文件台账；由文章封面/正文中的 URL 弱引用             |
