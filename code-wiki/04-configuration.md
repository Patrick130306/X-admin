# 04 - 配置与常量

## 4.1 config.php 完整常量说明

`x-admin/config.php` 是整个 PHP 应用的常量集中定义文件。所有常量均用 `if (!defined('XXX')) define('XXX', 'YYY');` 包裹，保证 CI 脚本、CLI、单元测试可以在 `require config.php` 之前提前定义以覆盖。

按用途分为 7 区：站点配置、路径、数据库、安全、静态生成、时区、版本。

### 4.1.1 站点配置区

```php
if (!defined('SITE_URL'))  define('SITE_URL',  'http://localhost');
if (!defined('ADMIN_URL')) define('ADMIN_URL', SITE_URL . '/x-admin/admin');
```

| 常量名      | 默认值                                     | 说明                                                                             |
|-------------|--------------------------------------------|----------------------------------------------------------------------------------|
| `SITE_URL`  | `'http://localhost'`                       | 站点对外 URL；生成 sitemap/rss、下载链接、上传预览都用它做绝对地址拼接           |
| `ADMIN_URL` | `SITE_URL . '/x-admin/admin'`              | 后台完整入口；用于邮件/帮助页中的跳转链接                                        |

### 4.1.2 路径区（6 个强制 + 2 个可覆盖）

```php
if (!defined('ROOT_PATH'))    define('ROOT_PATH',    __DIR__);
if (!defined('WEB_ROOT'))     define('WEB_ROOT',     dirname(__DIR__));
if (!defined('SYSTEM_PATH'))  define('SYSTEM_PATH',  ROOT_PATH . '/system');
if (!defined('ADMIN_PATH'))   define('ADMIN_PATH',   ROOT_PATH . '/admin');
if (!defined('DATA_PATH'))    define('DATA_PATH',    ROOT_PATH . '/data');
if (!defined('THEMES_PATH'))  define('THEMES_PATH',  ROOT_PATH . '/themes');
if (!defined('PLUGINS_PATH')) define('PLUGINS_PATH', ROOT_PATH . '/plugins');

// 两个可覆盖常量
if (!defined('CONTENT_PATH')) define('CONTENT_PATH', WEB_ROOT);
if (!defined('UPLOADS_PATH')) define('UPLOADS_PATH', WEB_ROOT . '/uploads');
```

| 常量名         | 默认值                      | 性质    | 说明                                                                    |
|----------------|-----------------------------|---------|-------------------------------------------------------------------------|
| `ROOT_PATH`    | `__DIR__`                   | 强制    | x-admin 应用根，即 config.php 所在目录                                 |
| `WEB_ROOT`     | `dirname(__DIR__)`          | 强制    | 项目根（上级），通常即静态首页所在目录                                 |
| `SYSTEM_PATH`  | ROOT + `/system`            | 强制    | 核心类目录                                                              |
| `ADMIN_PATH`   | ROOT + `/admin`             | 强制    | 后台页面目录                                                            |
| `DATA_PATH`    | ROOT + `/data`              | 强制    | xadmin.db 所在目录；需可写                                              |
| `THEMES_PATH`  | ROOT + `/themes`            | 强制    | 前台主题目录                                                            |
| `PLUGINS_PATH` | ROOT + `/plugins`           | 强制    | 插件目录                                                                |
| `CONTENT_PATH` | `WEB_ROOT`                  | 可覆盖 | 静态 HTML 产物输出根；CI 可改为 `dist/`                                 |
| `UPLOADS_PATH` | `WEB_ROOT . '/uploads'`     | 可覆盖 | 上传文件存储目录；CI 可与 CONTENT_PATH 一起定向到 `dist/uploads`        |

### 4.1.3 数据库区

```php
if (!defined('DB_FILE')) define('DB_FILE', DATA_PATH . '/xadmin.db');
if (!defined('DB_KEY'))  define('DB_KEY',  '');
```

| 常量名   | 默认值                         | 说明                                                            |
|----------|--------------------------------|-----------------------------------------------------------------|
| `DB_FILE`| `DATA_PATH . '/xadmin.db'`     | SQLite3 数据库绝对路径；install.php 首次访问会创建并导入 schema |
| `DB_KEY` | `''`                           | 预留：SQLite3 加密扩展启用时填写密钥                            |

### 4.1.4 安全区

```php
if (!defined('DEFAULT_ADMIN_USER')) define('DEFAULT_ADMIN_USER', 'admin');
if (!defined('DEFAULT_ADMIN_PASS')) define('DEFAULT_ADMIN_PASS', 'admin123');
if (!defined('SESSION_NAME'))       define('SESSION_NAME',       'XA_SESSION');
if (!defined('CSRF_EXPIRE'))        define('CSRF_EXPIRE',        3600);
if (!defined('DEBUG_MODE'))         define('DEBUG_MODE',         false);
if (!defined('ADMIN_EMAIL'))        define('ADMIN_EMAIL',        'admin@example.com');
```

| 常量名                | 默认值                | 说明                                                                        |
|-----------------------|-----------------------|-----------------------------------------------------------------------------|
| `DEFAULT_ADMIN_USER`  | `'admin'`             | install.php 首次安装时写入 users 表的默认用户名                            |
| `DEFAULT_ADMIN_PASS`  | `'admin123'`          | 默认登录密码；安装后建议立即修改；install.php 会 bcrypt 哈希后入库          |
| `SESSION_NAME`        | `'XA_SESSION'`        | session cookie 名；避免同主机多个项目冲突                                   |
| `CSRF_EXPIRE`         | `3600`                | CSRF Token 过期秒数（1 小时）                                               |
| `DEBUG_MODE`          | `false`               | 生产关闭错误屏幕输出，异常写 `DATA_PATH/error.log`；开发可 true             |
| `ADMIN_EMAIL`         | `'admin@example.com'` | 默认管理员邮箱；同时作为 settings.admin_email 的兜底                       |

### 4.1.5 静态生成区

```php
if (!defined('HTML_MINIFY'))   define('HTML_MINIFY',   false);
if (!defined('DEFAULT_THEME')) define('DEFAULT_THEME', 'default');
```

| 常量名          | 默认值      | 说明                                                                 |
|-----------------|-------------|----------------------------------------------------------------------|
| `HTML_MINIFY`   | `false`     | 静态生成后是否压缩 HTML 空白；大量 `<pre>` 时建议关闭                |
| `DEFAULT_THEME` | `'default'` | 默认主题；当 settings.theme 为空或主题缺失时回退使用                 |

### 4.1.6 时区

```php
if (!defined('XA_TIMEZONE')) define('XA_TIMEZONE', 'Asia/Shanghai');
date_default_timezone_set(XA_TIMEZONE);
```

| 常量名        | 默认值             | 说明                                                                |
|---------------|--------------------|---------------------------------------------------------------------|
| `XA_TIMEZONE` | `'Asia/Shanghai'`  | 所有 `date()` 与 SQLite `datetime('now','localtime')` 的时区锚点   |

### 4.1.7 版本

```php
if (!defined('XA_VERSION')) define('XA_VERSION', '0.1.6');
```

| 常量名       | 默认值      | 说明                                                                |
|--------------|-------------|---------------------------------------------------------------------|
| `XA_VERSION` | `'0.1.6'`   | 后台 help 页、静态页 meta generator 标签、升级脚本判断版本依赖依据 |

---

## 4.2 settings 表键值一览

`settings` 表用于可在后台随时修改的运行时配置，与 config.php 常量的区别：

- config.php：部署级常量；修改需要重新上传 PHP 文件；
- settings：运行级 KV；后台「系统设置」页即可修改；修改后影响下一次生成。

完整键值（含默认值）：

| 键名                | 类型 | 默认值                              | 含义                                                            |
|---------------------|------|-------------------------------------|-----------------------------------------------------------------|
| `site_title`        | 文本 | `'X-admin 站点'`                    | 站点名称；`<title>` 默认前缀                                    |
| `site_description`  | 文本 | `'X-admin 动静分离 CMS'`            | 首页 `<meta name="description">` 内容                           |
| `site_keywords`     | 文本 | `'cms,php,sqlite,static'`           | `<meta name="keywords">` 逗号分隔                               |
| `site_url`          | 文本 | 与 `SITE_URL` 常量一致              | 生成 sitemap/rss 中 `<loc>` 的绝对前缀；建议带协议、不带尾斜杠  |
| `site_icp`          | 文本 | `''`                                | 页脚 ICP 备案号                                                 |
| `site_footer`       | 文本 | `'© 2026 X-admin'`                  | 页脚版权文字；允许包含少量内联 HTML                             |
| `theme`             | 文本 | `'default'`                         | 当前主题目录名；后台 themes.php 切换后写此键                    |
| `posts_per_page`    | 数值 | `'10'`                              | 首页/分类/标签列表页每页条数；至少为 1                          |
| `admin_email`       | 文本 | 与 `ADMIN_EMAIL` 常量一致           | 通知邮箱；前台评论插件、后台告警入口使用                        |
| `enabled_plugins`   | JSON | `'[]'`                              | 字符串 JSON 数组；已启用插件目录名，例如 `["example","auto-slug"]` |
| `allow_register`    | 数值 | `'0'`                               | 预留：1 表示访客可自助注册新账号；0 关闭（默认）                |
| `comment_audit`     | 数值 | `'1'`                               | 预留：1 表示评论需先审核再展示；0 立即展示                      |
| `site_status`       | 数值 | `'1'`                               | 1=正常开放；0=临时关闭（预留维护模式）                          |

使用示例：

```php
$title = setting('site_title');
set_setting('posts_per_page', max(1, (int)gp('posts_per_page',10)));

$enabled = json_decode(setting('enabled_plugins','[]'), true);
$enabled[] = 'auto-slug';
set_setting('enabled_plugins', json_encode(array_values(array_unique($enabled))));
```

---

## 4.3 路径覆盖机制（CI / CLI）

### 4.3.1 if(!defined()) 保护机制

config.php 中每一行常量都用 `if (!defined('XXX'))` 保护：

- HTTP 正常访问时，常量从未被定义，所以按默认值生效；
- CI/CLI 脚本可以先 `define` 自己需要的常量，再 `require config.php`，`!defined` 为假，不会被 config.php 覆盖。

### 4.3.2 典型案例：build.php 输出到 dist/

`x-admin/build.php` 是 CLI 全量构建的标准入口，展示了如何修改 SITE_URL，并把静态产物输出到 `dist/` 子目录：

```php
<?php
// x-admin/build.php

// ▼ 必须写在 require config.php 之前
define('SITE_URL',     'https://example.com');
define('CONTENT_PATH', __DIR__ . '/../dist');
define('UPLOADS_PATH', __DIR__ . '/../dist/uploads');
define('DEBUG_MODE',   false);

require __DIR__ . '/config.php';
require SYSTEM_PATH . '/bootstrap.php';

$gen = new StaticGenerator();
$res = $gen->generateAll();

echo "=== 构建日志 (" . XA_VERSION . ") ===\n";
foreach ($res['log']    as $line) echo "  {$line}\n";
foreach ($res['errors'] as $err)  echo "! {$err}\n";
exit(empty($res['errors']) ? 0 : 1);
```

在 GitHub Actions（`.github/workflows/deploy.yml`）中调用：

```yaml
jobs:
  build:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v4
      - uses: shivammathur/setup-php@v2
        with:
          php-version: '8.1'
          extensions: pdo_sqlite, fileinfo, mbstring
      - name: 生成静态
        run: php x-admin/build.php
      - name: 发布
        uses: peaceiris/actions-gh-pages@v4
        with:
          github_token: ${{ secrets.GITHUB_TOKEN }}
          publish_dir: ./dist
```

### 4.3.3 常见覆盖组合

| 场景                        | 推荐覆盖的常量                                                          |
|-----------------------------|-------------------------------------------------------------------------|
| GitHub Pages 子路径         | `SITE_URL = 'https://user.github.io/repo'`                              |
| 产物同步到 OSS              | `CONTENT_PATH = './dist'`；CI 再调用 OSS 工具上传整个 dist             |
| 多站点共用 x-admin          | 同一份代码不同 build.php 分别 `define CONTENT_PATH / SITE_URL` 后执行  |
| 本地离线 file:// 查看       | `SITE_URL = ''` 并在主题中只用相对路径                                 |

---

## 4.4 setting() 与 set_setting()

### 4.4.1 setting() 全局静态缓存

定义位置：`x-admin/system/bootstrap.php`。首次调用时一次性 `SELECT k,v FROM settings` 全部读入全局 `$XA_SETTINGS_CACHE`，后续命中内存，不再查库。

```php
function setting($key, $default = '') {
    global $XA_SETTINGS_CACHE;
    if ($XA_SETTINGS_CACHE === null) {
        $XA_SETTINGS_CACHE = [];
        $rows = db()->all("SELECT k,v FROM settings");
        foreach ($rows as $row) $XA_SETTINGS_CACHE[$row['k']] = $row['v'];
    }
    return array_key_exists($key, $XA_SETTINGS_CACHE) ? $XA_SETTINGS_CACHE[$key] : $default;
}
```

优点：生成器频繁读取 `theme / posts_per_page / site_title` 等也只有 1 次 SQL。

### 4.4.2 set_setting() 同步写缓存

写入时用 SQLite 的 `INSERT OR REPLACE`（k 是 PRIMARY KEY），并同步刷新缓存：

```php
function set_setting($key, $value) {
    global $XA_SETTINGS_CACHE;
    db()->exec("INSERT OR REPLACE INTO settings(k,v) VALUES(?,?)", [$key, (string)$value]);
    if ($XA_SETTINGS_CACHE !== null) {
        $XA_SETTINGS_CACHE[$key] = (string)$value;
    }
    return true;
}
```

### 4.4.3 历史教训：升级脚本中不要先 setting() 再 UPDATE

场景回顾：0.1.3 → 0.1.4 升级脚本希望新增 `posts_per_page` 键并批量更新：

```php
// ❌ 错误写法
$perPage = setting('posts_per_page', '10'); // ① 首次调用一次性加载整张 settings 表
db()->update('settings', ['v'=>'20'], 'k = ?', ['posts_per_page']); // ② 直接 UPDATE 表
echo setting('posts_per_page');              // ③ 读到的仍然是 ① 缓存里的旧值 10
```

后果：升级脚本后续生成了错误的分页。

**正确做法（三选一）**：

- 方案 A：先写，再读：
  ```php
  db()->exec("INSERT OR REPLACE INTO settings(k,v) VALUES('posts_per_page','20')");
  $perPage = setting('posts_per_page');   // OK: 20
  ```
- 方案 B：使用 `set_setting()`，自动同步刷新缓存：
  ```php
  set_setting('posts_per_page', '20');
  $perPage = setting('posts_per_page');   // OK: 20
  ```
- 方案 C：升级脚本不走缓存，直接原生查：
  ```php
  $perPage = db()->val("SELECT v FROM settings WHERE k = ?", ['posts_per_page']);
  ```

升级脚本模板推荐写法：

```php
require __DIR__ . '/../config.php';
require SYSTEM_PATH . '/bootstrap.php';

$from = '0.1.3';
$to   = XA_VERSION;

// 1) 先做所有 schema/data 变更
set_setting('posts_per_page', max(1, (int)(setting('posts_per_page', 10))));

// 2) 显式重置缓存，让后续 setting() 重新从库读取
$GLOBALS['XA_SETTINGS_CACHE'] = null;

// 3) 执行业务（重新生成）
$gen = new StaticGenerator();
$gen->generateAll();
echo "升级 $from → $to 完成\n";
```

一句话记忆：先写后读，或用 set_setting；不要先 setting() 再直接 UPDATE settings 表。
