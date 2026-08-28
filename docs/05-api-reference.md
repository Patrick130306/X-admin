# API 与钩子参考

## Database 类

数据库操作封装，基于 PDO + SQLite3。通过 `db()` 全局函数获取单例。

### 方法签名

```php
// 获取数据库单例
db(): Database

// 连接
$conn->connect(): PDO

// 执行 SQL（无结果返回）
$conn->exec(string $sql): void
$conn->run(string $sql, array $params = []): PDOStatement

// 查询
$conn->one(string $sql, array $params = []): array|null     // 单行
$conn->all(string $sql, array $params = []): array          // 多行
$conn->val(string $sql, array $params = []): mixed          // 单值
$conn->count(string $table, string $where = '1=1'): int     // 计数

// CRUD
$conn->insert(string $table, array $data): int               // 返回 lastInsertId
$conn->update(string $table, array $data, string $where, array $params): int
$conn->delete(string $table, string $where, array $params): int
```

### 使用示例

```php
// 查询
$row = db()->one('SELECT * FROM contents WHERE id=:id', [':id' => 1]);
$items = db()->all('SELECT * FROM contents WHERE status=:s', [':s' => 'published']);
$count = db()->val('SELECT COUNT(*) FROM contents');
$cnt = db()->count('contents', "type='article' AND status='published'");

// 插入
$id = db()->insert('contents', [
    'title' => '标题',
    'slug'  => 'title',
    'content_md' => '内容',
    'created_at' => date('Y-m-d H:i:s'),
]);

// 更新
db()->update('contents', ['title' => '新标题'], 'id=:id', [':id' => 1]);

// 删除
db()->delete('contents', 'id=:id', [':id' => 1]);

// 执行原始 SQL
db()->exec('CREATE INDEX IF NOT EXISTS idx_slug ON contents(slug)');
```

## Auth 类

认证与 CSRF 防护。通过 `Auth::方法名()` 静态调用。

### 方法签名

```php
Auth::login(string $user, string $pass): bool        // 登录
Auth::logout(): void                                  // 退出
Auth::check(): bool                                   // 是否已登录
Auth::requireLogin(): void                            // 要求登录（未登录则重定向）
Auth::user(): array|null                              // 获取当前用户信息

Auth::csrfToken(): string                             // 生成/获取 CSRF Token
Auth::csrfField(): string                             // 输出隐藏域 HTML
Auth::csrfVerify(string $token): bool                 // 验证 Token
Auth::csrfGuard(): void                               // POST 请求自动校验（失败时 flash+redirect）
```

### CSRF 使用

```php
// 表单中输出隐藏域
<form method="POST">
    <?= Auth::csrfField() ?>
    <!-- <input type="hidden" name="_csrf" value="..."> -->
</form>

// AJAX 请求带 Token
fetch('api/upload.php', {
    method: 'POST',
    headers: {
        'Content-Type': 'application/x-www-form-urlencoded',
        'X-CSRF-Token': window.XA_CSRF
    },
    body: 'file=...'
});

// 前端获取 Token
var csrf = <?= json_encode(Auth::csrfToken()) ?>;
```

## StaticGenerator 类

静态 HTML 生成器。通过 `new StaticGenerator()` 实例化。

### 方法签名

```php
$gen = new StaticGenerator();

// 全量生成（所有静态页）
$gen->generateAll(): array  // 返回日志数组

// 增量生成（单篇内容变更）
$gen->generateContent(
    int $contentId,
    ?string $oldSlug = null,
    int $oldCategoryId = 0,
    array $oldTagIds = []
): array

// 删除内容时清理
$gen->deleteContent(int $contentId): array

// 单独生成
$gen->generateIndex(): array          // 首页（含分页）
$gen->generateCategories(?int $id = null): array    // 分类页
$gen->generateTags(?int $id = null): array           // 标签页
$gen->generateArticles(): array        // 所有文章页
$gen->generatePages(): array          // 所有单页
$gen->generateSitemap(): array        // sitemap.xml
$gen->generateRss(): array            // rss.xml
$gen->generateRobots(): array         // robots.txt
$gen->generateSearchIndex(): array    // search-index.json
$gen->generateSearch(): array         // search.html
```

### 使用示例

```php
// 全量生成
$gen = new StaticGenerator();
$log = $gen->generateAll();

// 增量生成（编辑文章，分类从旧分类3改为新分类5）
$gen->generateContent($articleId, $oldSlug, 3, $oldTagIds);
```

## Hook 类

钩子/插件系统。通过 `hook()` 全局函数获取实例。

### 方法签名

```php
hook(): Hook                                    // 获取 Hook 单例
$hook->register(string $name, callable $cb, int $priority = 10): void
$hook->fire(string $name, array $params = []): void          // 触发动作
$hook->filter(string $name, $value, ...$args): mixed         // 触发过滤
$hook->has(string $name): bool                                // 是否有监听
$hook->loadPlugins(): void                                   // 加载已启用插件
$hook->scanPlugins(): array                                  // 扫描所有插件
$hook->loaded(): array                                       // 已加载插件清单

// 插件内便捷函数
xa_hook(string $name, callable $cb, int $priority = 10): void
```

## 钩子点清单

### content.save

**类型**：fire（动作）  
**参数**：`['data' => &$data, 'id' => $id, 'type' => 'article'|'page']`  
**触发**：保存文章/单页时

```php
xa_hook('content.save', function (&$params) {
    // 修改保存数据
    $params['data']['title'] = trim($params['data']['title']);
}, 10);
```

### content.delete

**类型**：fire（动作）  
**参数**：`['id' => $id, 'row' => $row]`  
**触发**：删除内容时

### slug.make

**类型**：filter（过滤）  
**参数**：`($slug, ['title' => $title, 'type' => $type, 'id' => $id, 'input' => $input])`  
**触发**：生成 slug 时  
**返回**：修改后的 slug 字符串

```php
xa_hook('slug.make', function ($slug, $params) {
    // 自定义 slug 生成逻辑
    return my_slug_function($params['title']);
}, 10);
```

### static.before / static.after

**类型**：fire  
**参数**：`['scope' => 'all'|'content', 'log' => &$log]`（after 含 log）  
**触发**：静态生成前/后

### static.html

**类型**：filter  
**参数**：`($html, $tpl, $vars)`  
**触发**：HTML 生成后、写入文件前  
**返回**：修改后的 HTML

```php
xa_hook('static.html', function ($html, $tpl, $vars) {
    if ($tpl === 'article.php') {
        // 在文章页插入自定义内容
        $html = str_replace('</body>', '<script>...</script></body>', $html);
    }
    return $html;
}, 10);
```

### user.login / user.logout

**类型**：fire  
**参数**：`['user' => $user]`（login）  
**触发**：用户登录/退出时

### admin.sidebar

**类型**：fire  
**参数**：`[&$params]`  
**触发**：后台侧边栏渲染时

### theme.header / theme.footer

**类型**：fire  
**参数**：`[&$params]`  
**触发**：模板头部/底部输出时

## 辅助函数

### helpers.php

```php
e($string): string                           // HTML 转义
make_slug($str, $fallback = ''): string      // 生成 slug
fmt_date($time, $format = 'Y-m-d'): string   // 日期格式化
flash($key, $msg = null): void|string        // 闪存消息
post($key, $default = ''): mixed             // 获取 POST 参数
setting($key, $default = ''): string         // 读取系统设置
excerpt($html, $length = 200): string        // 提取摘要
md_to_html($markdown): string               // Markdown 转 HTML
rand_str($len = 16): string                  // 随机字符串
```

### 链接生成函数

```php
article_url($slug): string          // → /article/$slug.html
category_url($slug): string         // → /category/$slug.html
tag_url($slug): string              // → /tag/$slug.html
page_url($slug): string             // → /page/$slug.html
paginate_url($type, $slug, $page): string
pagination($page, $pages, $type, $slug = ''): void  // 输出分页 HTML
```

## 数据库表结构

| 表名 | 说明 | 主要字段 |
|------|------|---------|
| users | 用户 | id, username, password_hash, role, created_at |
| categories | 分类 | id, name, slug, description, sort, created_at |
| tags | 标签 | id, name, slug, created_at |
| contents | 内容 | id, type(article/page), title, slug, excerpt, content_md, content_html, category_id, status, cover, sort, views, seo_title, seo_keywords, seo_description, published_at, created_at, updated_at |
| content_tags | 内容-标签关联 | content_id, tag_id |
| links | 友情链接 | id, name, url, description, sort, status, created_at |
| menus | 导航菜单 | id, name, url, target, parent_id, sort, status, created_at |
| settings | 系统设置 | key_name, val |
| uploads | 上传记录 | id, filename, original_name, path, size, mime, created_at |
