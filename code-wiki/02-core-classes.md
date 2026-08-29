# 02 - 核心类与函数详解

## 2.1 Database 类（单例 + PDO SQLite3）

位置：`x-admin/system/Database.php`。项目通过全局便捷函数 `db()` 获取单例：

```php
function db() {
    static $db = null;
    if ($db === null) $db = Database::connect(DB_FILE);
    return $db;
}
```

### 2.1.1 PDO 连接配置

```php
$pdo = new PDO('sqlite:' . $file);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
$pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
$pdo->exec("PRAGMA foreign_keys = ON;");
$pdo->exec("PRAGMA journal_mode = WAL;");
$pdo->setAttribute(PDO::ATTR_TIMEOUT, 30);
```

额外在高并发写入前执行：`$pdo->exec("PRAGMA synchronous = NORMAL;");`，兼顾安全与生成速度。

### 2.1.2 方法总览

| 方法      | 签名                                           | 说明                                               |
|-----------|------------------------------------------------|----------------------------------------------------|
| `connect` | `static connect(string $file): self`           | 单例入口，首次创建并保存静态 `$instance`           |
| `pdo`     | `pdo(): PDO`                                   | 返回底层 PDO 实例（事务时直接用）                  |
| `exec`    | `exec(string $sql, array $params=[]): int`     | 执行 DDL/批量 SQL，返回受影响行数                  |
| `run`     | `run(string $sql, array $params=[]): PDOStatement` | 通用执行，返回已 execute 的 statement           |
| `one`     | `one(string $sql, array $params=[]): array\|false` | 获取单条关联数组                              |
| `all`     | `all(string $sql, array $params=[]): array`    | 获取所有行数组                                     |
| `val`     | `val(string $sql, array $params=[]): mixed`    | 获取首行首列标量值（count/sum/max…）               |
| `insert`  | `insert(string $table, array $data): string`   | 插入一行，返回 `lastInsertId`                      |
| `update`  | `update(string $table, array $data, string $where, array $params=[]): int` | 按条件更新 |
| `delete`  | `delete(string $table, string $where, array $params=[]): int` | 按条件删除行 |
| `count`   | `count(string $table, string $where='1=1', array $params=[]): int` | 便捷 count |

### 2.1.3 安全策略

- **字段名白名单**：`insert/update/delete/count` 中所有 `$table` 与 `array_keys($data)` 必须通过正则 `/^[A-Za-z_][A-Za-z0-9_]*$/`，否则抛异常，防止字段注入；
- **IN 自动展开**：若 `$params` 中某一项是数组，`run()` 会将其替换成 `?, ?, ?` 并展开绑定；
- **错误屏蔽**：当 `DEBUG_MODE === false` 时，捕获 `PDOException` 后统一写入日志文件 `DATA_PATH.'/error.log'`，对外只显示「系统错误，请稍后重试」的通用字符串。

### 2.1.4 各方法示例代码

#### connect / pdo

```php
$db = Database::connect(DB_FILE);

$pdo = $db->pdo();
$pdo->beginTransaction();
try {
    $db->insert('contents', [...]);
    $db->insert('content_tags', [...]);
    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    throw $e;
}
```

#### exec

```php
$sql = file_get_contents(SYSTEM_PATH . '/schema.sql');
db()->exec($sql);
```

#### run

```php
$stmt = db()->run(
    "SELECT id,title FROM contents WHERE status = ? AND category_id = ? ORDER BY id DESC LIMIT 10",
    ['published', 3]
);
while ($row = $stmt->fetch()) { /* ... */ }
```

#### one

```php
$cat = db()->one("SELECT * FROM categories WHERE slug = ?", ['php-basics']);
if ($cat) echo $cat['name'];
```

#### all

```php
$drafts = db()->all(
    "SELECT id,title,created_at FROM contents WHERE status = ? ORDER BY id DESC",
    ['draft']
);
```

#### val

```php
$total = db()->val(
    "SELECT COUNT(*) FROM contents WHERE type = ? AND status = ?",
    ['article', 'published']
);
$maxId = db()->val("SELECT MAX(id) FROM categories");
```

#### insert

```php
$newId = db()->insert('contents', [
    'type'         => 'article',
    'title'        => '我的第一篇文章',
    'slug'         => 'my-first-post',
    'status'       => 'published',
    'content_md'   => '# Hello',
    'content_html' => '<h1>Hello</h1>',
    'category_id'  => 1,
    'author_id'    => 1,
    'published_at' => date('Y-m-d H:i:s'),
]);
echo "新文章 ID：$newId";
```

#### update

```php
db()->update(
    'contents',
    ['title' => '新标题', 'seo_description' => '一句话描述'],
    'id = ?',
    [$id]
);
```

#### delete

```php
db()->delete('content_tags', 'content_id = ?', [$id]);
db()->delete('contents', 'id = ?', [$id]);
```

#### count

```php
if (db()->count('categories', 'slug = ? AND id <> ?', [$slug, $excludeId]) > 0) {
    flash('err', '分类别名已存在');
}
```

## 2.2 Hook 类

位置：`x-admin/system/Hook.php`。X-admin 插件机制唯一入口。通过全局 `hook()` 获取单例。

### 2.2.1 方法总览

| 方法          | 签名                                                      | 说明                                                         |
|---------------|-----------------------------------------------------------|--------------------------------------------------------------|
| `register`    | `register(string $tag, callable $callback, int $priority=10): void` | 挂载回调；priority 越小越先执行 |
| `fire`        | `fire(string $tag, array $args=[]): void`                 | 触发动作钩子，无返回值；`$args` 可按引用修改外部变量         |
| `filter`      | `filter(string $tag, mixed $value, array $args=[]): mixed`| 触发过滤钩子，链式修改并返回最终 `$value`                    |
| `has`         | `has(string $tag): bool`                                  | 是否已注册该钩子                                             |
| `loadPlugins` | `loadPlugins(): void`                                     | 读 `settings.enabled_plugins` JSON，逐个 `include plugin.php`|
| `scanPlugins` | `scanPlugins(): array`                                    | 扫描 `PLUGINS_PATH` 下所有目录，读取 `manifest.php` 返回数组 |

### 2.2.2 便捷函数 xa_hook

```php
function xa_hook($tag, ...$args) { hook()->fire($tag, $args); }
```

### 2.2.3 典型用法

```php
hook()->register('content.save', function ($contentId, &$data) {
    if (empty($data['seo_title'])) $data['seo_title'] = $data['title'];
}, 10);

hook()->register('user.login', function ($userId, $username) {
    file_put_contents(DATA_PATH.'/login.log', date('c')." $userId $username\n", FILE_APPEND);
});

hook()->register('static.html', function ($html, $ctx) {
    $ga = "<script async src='https://www.googletagmanager.com/gtag/js?id=G-XXX'></script>";
    return str_replace('</head>', $ga . '</head>', $html);
}, 20);

hook()->register('slug.make', function ($slug, $title, $id) {
    return date('Ymd/') . $slug;
}, 5);
```

## 2.3 Auth 类

位置：`x-admin/system/Auth.php`。静态类，负责后台会话、CSRF、登录限速。

### 2.3.1 方法总览

| 方法            | 签名                                                         | 说明                                                         |
|-----------------|--------------------------------------------------------------|--------------------------------------------------------------|
| `login`         | `login(string $username, string $password): true\|array`     | `password_verify` + `session_regenerate_id(true)`；触发 `user.login`；若用户 `status=0` 返回错误数组 |
| `logout`        | `logout(): void`                                             | 触发 `user.logout`；清空 session；删 cookie；`session_destroy`|
| `check`         | `check(): bool`                                              | 当前是否已登录                                               |
| `user`          | `user(): array\|null`                                        | 返回当前用户完整行                                           |
| `requireLogin`  | `requireLogin(): void`                                       | 未登录则 302 跳 `login.php?redirect=<currentUrl>`            |
| `csrfToken`     | `csrfToken(): string`                                        | 生成或取现有 token，写入 session，附带过期时间戳             |
| `csrfVerify`    | `csrfVerify(string $token): bool`                            | `hash_equals` 对比 + 过期校验                                |
| `csrfField`     | `csrfField(): string`                                        | 返回 `<input type="hidden" name="_token" value="…">`         |
| `csrfGuard`     | `csrfGuard(): void`                                          | POST 统一入口校验：AJAX 返回 JSON 419；普通表单 302 + flash  |
| `loginThrottle` | `loginThrottle(string $key, int $max=5, int $ttl=300): bool` | 5 分钟内同一 IP/用户名最多尝试 5 次                          |
| `isAjax`        | `isAjax(): bool`                                             | `X-Requested-With: XMLHttpRequest` 判断                      |
| `backUrl`       | `backUrl(string $fallback='index.php'): string`             | 从 `redirect` 参数取，同源判断 + CRLF 注入过滤               |
| `currentUrl`    | `currentUrl(): string`                                       | 当前请求 URI（包含 path+query）                              |

### 2.3.2 关键细节

- **password_verify**：注册/安装时使用 `password_hash($pass, PASSWORD_DEFAULT)`；禁止明文存储；
- **session_regenerate_id(true)**：登录成功后删除旧 session，防范 Session Fixation；
- **CSRF hash_equals**：防止时序攻击；token 过期 `CSRF_EXPIRE` 秒（默认 3600）；
- **csrfGuard 不白屏**：普通表单失败不会输出 JSON，而是跳转 + flash 提示；
- **登录防爆破**：`loginThrottle()` 5 分钟 5 次失败后临时锁定该 IP+用户名组合；
- **CRLF 防护**：`backUrl()` 使用 `preg_replace('/[\r\n].*/s', '', $url)` 截断换行。

## 2.4 StaticGenerator + XATplHelpers

位置：`x-admin/system/Generator.php`。

### 2.4.1 StaticGenerator 构造函数

```php
public function __construct() {
    $this->theme     = setting('theme') ?: DEFAULT_THEME;
    $this->perPage   = max(1, (int)(setting('posts_per_page') ?: 10));
    $this->site      = [ /* title/description/keywords/url/icp/footer */ ];
    $this->buildNav();
    $this->links     = db()->all("SELECT * FROM links WHERE status=1 ORDER BY sort ASC, id ASC");
    $this->assetsDir = 'assets/' . $this->theme;
}
```

### 2.4.2 StaticGenerator API 总览

| 方法                 | 签名                                                         | 说明                                                         |
|----------------------|--------------------------------------------------------------|--------------------------------------------------------------|
| `generateAll`        | `generateAll(): array`                                       | 10 个子方法独立 try-catch，返回 `['log'=>[...], 'errors'=>[...]]` |
| `generateIndex`      | `generateIndex(): void`                                      | 首页 `index.html` + 分页 `page/N.html`；`cleanPagination()`  |
| `generateCategories` | `generateCategories($onlyId=null): void`                     | 分类列表；传 `onlyId` 只重建特定分类，用于增量               |
| `generateTags`       | `generateTags($onlyId=null): void`                           | 同上，标签列表                                               |
| `generateArticles`   | `generateArticles(): void`                                   | 遍历所有已发布文章逐一生成详情页                             |
| `generatePages`      | `generatePages(): void`                                      | 遍历所有单页                                                |
| `generateSitemap`    | `generateSitemap(): void`                                    | `sitemap.xml`                                               |
| `generateRss`        | `generateRss(): void`                                        | `rss.xml`：最近 `perPage*2` 篇已发布文章                    |
| `generateRobots`     | `generateRobots(): void`                                     | `robots.txt`                                                |
| `generateSearchIndex`| `generateSearchIndex(): void`                                | `search-index.json`：`{title,url,date,category,tags,excerpt,text 800字}` |
| `generateSearch`     | `generateSearch(): void`                                     | `search.html`：主题 `search.php` 壳 + 引入 search-index      |
| `generateContent`    | `generateContent(int $id, $oldSlug,$oldCat,$oldTags): void`  | 智能增量：详情 + 新旧分类 + 新旧标签 + 首页 + 上/下一篇 + 站点文件 |
| `deleteContent`      | `deleteContent(array $row): void`                            | 删除静态文件 + 重建受影响列表页 + 站点文件                   |

#### generateAll 安全拆分

```php
public function generateAll(): array {
    $log = $errors = [];
    $tasks = [
        'generateArticles','generatePages','generateIndex',
        'generateCategories','generateTags',
        'generateSitemap','generateRss','generateRobots',
        'generateSearchIndex','generateSearch',
    ];
    foreach ($tasks as $method) {
        try {
            $this->$method();
            $log[] = "✓ $method 完成";
        } catch (Throwable $e) {
            $errors[] = "$method 失败: " . $e->getMessage();
            $log[]    = "✗ $method 失败（已跳过，继续其它任务）";
        }
    }
    return compact('log','errors');
}
```

### 2.4.3 render 流程详解

```php
protected function render(string $tpl, array $vars = [], int $depth = 0): string {
    // 1) 深度 → $base 相对根
    $base = $depth === 0 ? '.' : rtrim(str_repeat('../', $depth), '/');

    // 2) 公共变量
    $defaults = [
        'base'      => $base,
        'site'      => $this->site,
        'nav'       => $this->nav,
        'links'     => $this->links,
        'assetsDir' => $base . '/' . $this->assetsDir,
        't'         => new XATplHelpers($this, $depth),
        'tpl'       => $tpl,
    ];
    $vars = array_merge($defaults, $vars);

    // 3) 主题 functions 仅加载一次
    $this->loadThemeFunctions();

    // 4) 模板回退：category → list → 404
    $file = $this->resolveTemplate($tpl);

    // 5) 输出缓冲 + extract
    ob_start();
    extract($vars, EXTR_SKIP);
    include $this->themePath . '/header.php';
    include $file;
    include $this->themePath . '/footer.php';
    $html = ob_get_clean();

    // 6) Hook 过滤
    $html = hook()->filter('static.html', $html, compact('tpl','vars','depth'));

    // 7) 可选压缩
    if (HTML_MINIFY) $html = $this->minifyHtml($html);

    return $html;
}
```

### 2.4.4 XATplHelpers 方法总览

| 方法       | 签名                                                                | 说明                                                         |
|------------|---------------------------------------------------------------------|--------------------------------------------------------------|
| `asset`    | `asset(string $path): string`                                       | `$base/assets/<theme>/<path>`                                |
| `article`  | `article(array\|int $rowOrId): string`                              | `$base/article/<slug>.html`                                  |
| `category` | `category(array\|int\|string $rowOrIdOrSlug, int $page=1): string`  | `$base/category/<slug>[/page/<p>].html`                      |
| `tag`      | `tag(array\|int\|string $rowOrIdOrSlug, int $page=1): string`       | 同上 `tag/...`                                               |
| `page`     | `page(array\|int\|string $rowOrIdOrSlug): string`                   | `$base/page/<slug>.html`                                     |
| `home`     | `home(int $page=1): string`                                         | 首页；第 N 页 → `$base/page/<N>.html`                        |
| `pager`    | `pager(string $type, $slug, int $p, int $pages, string $title=''): string` | HTML 分页条 |

## 2.5 Markdown 类

位置：`x-admin/system/Markdown.php`。自带解析器，无外部依赖。

### 2.5.1 支持语法清单

- **标题**：`# H1` 到 `###### H6`，兼容 `# 标题 #` 闭合写法；
- **强调**：`**粗**` / `*斜*` / `***粗斜***` / `~~删除~~`；
- **行内代码**：`` `code` ``；
- **代码块**：` ``` ` 围栏代码块（可选语言标识）与 4 空格缩进代码块；
- **引用**：`> 引用文本`，支持嵌套；
- **列表**：`- / * / +` 无序列表与 `1. / 2.` 有序列表，支持缩进嵌套；
- **表格**：表头 + `\| --- \| --- \|` 分隔；
- **链接**：`[文本](url "title")` + 自动识别 URL 变链接；
- **图片**：`![alt](url "title")`；
- **水平线**：`---` / `***` / `___`；
- **段落**：空行分隔自动 `<p>`；
- **自动 HTML 转义**：非代码区尖括号实体化。

### 2.5.2 解析策略（三阶段）

1. **保护代码区**：按顺序提取围栏块、缩进代码块、行内代码为 `[[CODE_BLOCK_0]]` / `[[INLINE_CODE_1]]` 占位符存入 `$this->codeStore[]`；
2. **按行处理块级**：行扫描识别标题/引用/列表/表格/分隔线/段落，段落内递归处理行内语法；
3. **还原占位符**：将占位符替换回原始代码字符串，避免代码内容被误当作 Markdown 强调/链接解析。

### 2.5.3 安全特性

- `inline($text)` 先 `htmlspecialchars` 再匹配 Markdown 语法；
- `safeUrl($url)` 过滤 `javascript:` / `vbscript:` / `data:` 协议，返回 `#`；

```php
protected function safeUrl(string $url): string {
    if ($url === '') return '';
    if (preg_match('/^(javascript|vbscript|data):/i', $url)) return '#';
    return htmlspecialchars($url, ENT_QUOTES, 'UTF-8');
}
```

### 2.5.4 全局便捷函数

```php
function md_to_html($text) {
    static $md = null;
    if ($md === null) $md = new Markdown();
    return $md->parse($text);
}
```

## 2.6 helpers.php 工具函数

位置：`x-admin/system/helpers.php`。

| 函数         | 签名                                                  | 说明                                                         |
|--------------|-------------------------------------------------------|--------------------------------------------------------------|
| `e`          | `e($s): string`                                       | `htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8')`          |
| `redirect`   | `redirect(string $url): void`                         | `header('Location: ' . $url); exit;`                         |
| `gp`         | `gp(string $k, $def=null): mixed`                     | `$_GET` + `$_POST` 合并取，去空白                            |
| `post`       | `post(string $k, $def=null): mixed`                   | 仅 `$_POST`                                                  |
| `json_out`   | `json_out($data, int $code=200): void`                | JSON 输出并 exit                                             |
| `rand_str`   | `rand_str(int $len=6, string $pool='0123456789abcdef'): string` | 上传文件名后缀随机串                                 |
| `make_slug`  | `make_slug(string $title, int $id=0): string`         | 三段回退：① 提取英文 ASCII ② 纯中文 `zh2pinyin` ③ 空串 `post-xxxxxxxx`；最后 `slug.make` filter |
| `fmt_date`   | `fmt_date($ts=null, string $f='Y-m-d H:i'): string`   | 统一日期格式化                                               |
| `flash`      | `flash(string $level, string $msg): void`             | 写入 `$_SESSION['_flash'][]`                                 |
| `show_flash` | `show_flash(): void`                                  | 读取并清空 flash，输出 `<div class="alert alert-{$level}">`  |
| `excerpt`    | `excerpt(string $html, int $len=220, string $end='…'): string` | `strip_tags` → 压空白 → `mb_substr` 安全截断        |
| `safe_path`  | `safe_path(string $name): string`                     | `basename` + 禁止开头 `.`，防目录穿越                        |
| `rrmdir`     | `rrmdir(string $dir): bool`                           | 递归删非空目录                                               |
| `rcopy`      | `rcopy(string $src, string $dst): bool`               | 递归拷贝目录                                                 |
| `size_h`     | `size_h(int $bytes): string`                          | 人可读文件大小                                               |
| `here`       | `here(): string`                                      | 调试：返回调用文件:L                                         |

### make_slug 重点说明

```php
function make_slug(string $title, int $id = 0): string {
    $slug = '';
    // ① 先提取 ASCII 英数/连字符/下划线
    if (preg_match_all('/[A-Za-z0-9_-]+/', $title, $m)) {
        $slug = strtolower(implode('-', $m[0]));
    }
    // ② 回退：拼音
    if ($slug === '' && trim($title) !== '') {
        $slug = strtolower(preg_replace('/[^a-z0-9_-]+/', '-', zh2pinyin($title)));
        $slug = trim($slug, '-');
    }
    // ③ 兜底随机
    if ($slug === '') {
        $slug = 'post-' . substr(md5($title . $id . microtime(true)), 0, 8);
    }
    return hook()->filter('slug.make', $slug, $title, $id);
}
```

## 2.7 pinyin.php

位置：`x-admin/system/pinyin.php`。唯一暴露函数 `zh2pinyin(string $s): string`。

### 2.7.1 实现原理

1. **3500+ 常用字映射表**：文件顶部定义按拼音音节分组的汉字数组；
2. **反查索引**：首次调用时构建 `$charIndex['阿'] = 'a'` 静态哈希表，O(1) 查找；
3. **逐字符替换**：`mb_strlen` 逐字符处理——命中索引则写拼音，ASCII 原样保留，其它字符丢弃；
4. **规整**：`preg_replace('/-+/', '-', trim($out, '-'))`。

### 2.7.2 典型用例

```php
echo zh2pinyin('你好，世界');      // ni-hao-shi-jie
echo zh2pinyin('PHP 入门教程');    // PHP-ru-men-jiao-cheng
echo make_slug('PHP 入门教程', 99);// php-ru-men-jiao-cheng
```

主要服务于 `make_slug` 中文 slug 回退场景，不追求覆盖 GBK 全集，生僻字落到第 ③ 段的随机 `post-xxxxxxxx` 兜底。
