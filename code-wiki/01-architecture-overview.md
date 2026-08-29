# 01 - 项目架构概览

## 1.1 设计理念

X-admin 是一套典型的「动静分离」轻量级 CMS 系统，其核心思想可以概括为：**后台动态管理 + 前端纯静态输出**。具体来说：

- **后台管理端（动态）**：使用 PHP 7.4+ 原生开发，依赖 PDO 扩展连接 SQLite3 单文件数据库。管理员通过 `x-admin/admin/` 目录下的 PHP 页面进行登录、文章撰写、分类管理、主题切换、插件启用等操作。所有读写均走 PHP + SQLite，不依赖 MySQL、Redis 等外置服务。
- **前端站点（静态）**：当管理员点击「一键生成」或在保存文章时触发增量生成，系统会将数据库中的内容、分类、标签、导航、友情链接等信息通过主题模板渲染为 **纯静态 HTML 文件**，直接输出到站点根目录（或自定义 `CONTENT_PATH`）。最终访客访问的 `index.html`、`article/slug.html`、`category/slug.html`、`tag/slug.html`、`page/slug.html`、`search.html` 全部由 Nginx/Apache 直接读取文件，**不经过任何 PHP 解析**。
- **零配置部署**：数据库就是 `x-admin/data/xadmin.db` 一个 SQLite 文件，上传整个项目到支持 PHP 的虚拟主机即可运行；生成后的静态目录甚至可以单独发布到 GitHub Pages、Vercel、Netlify、对象存储等任意静态托管平台，彻底脱离 PHP。
- **无 Composer 依赖**：所有核心类（Database、Auth、Hook、Markdown、Generator、Pinyin 等）均手写实现，使用 `require` 手动加载，保持代码库轻量、可控、易读。
- **Hook 钩子扩展**：系统内置 `Hook` 类，支持动作钩子（action）和过滤钩子（filter），第三方「插件」通过 `register` 挂载回调即可在不改动核心源码的前提下扩展功能。

### 动静分离的 4 个优点

1. **极致性能**：访客请求由 Nginx/Apache 直接返回静态 HTML，天然支持 CDN 与浏览器缓存，单机可抗万级 QPS，与纯 PHP 动态站点相比性能提升数十至上百倍。
2. **部署灵活**：后台可部署在廉价 PHP 主机（如 10 元/月的虚拟主机），生成的静态产物可推送到 GitHub Pages / Cloudflare Pages / OSS 等高性能全球节点，前后端物理解耦。
3. **成本极低**：数据库为单文件 SQLite，无需购买 MySQL RDS；静态文件几乎不消耗 PHP-CGI 与内存资源；一台最低配 VPS 即可承载数百万月 PV。
4. **安全加固**：公网只暴露静态文件，PHP 后台路径可改名、可限制 IP、可启用 HTTP Basic Auth；SQL 注入（PDO 预处理）、XSS（Markdown 转义 + 模板 `e()` 输出）、CSRF（Token 校验）、爆破（登录限速）均已内置防护。

## 1.2 目录结构

```
X-admin/                           # 项目根（= WEB_ROOT，静态产物默认输出到此）
├── index.html                     # 首页（静态生成产物）
├── rss.xml                        # RSS 订阅（静态生成产物）
├── sitemap.xml                    # 站点地图（静态生成产物）
├── robots.txt                     # 爬虫规则（静态生成产物）
├── search.html                    # 客户端搜索页面（StaticGenerator 生成的搜索壳）
├── search-index.json              # 搜索索引 JSON（标题、URL、摘要、正文前 800 字）
├── article/                       # 文章详情页目录（静态生成产物）
│   └── <slug>.html
├── category/                      # 分类列表页目录（静态生成产物）
│   └── <slug>[/page/2].html
├── tag/                           # 标签列表页目录（静态生成产物）
│   └── <slug>[/page/2].html
├── page/                          # 单页面目录（静态生成产物）
│   └── <slug>.html
├── assets/                        # 前台主题公共静态资源（不随生成覆盖）
│   ├── default/
│   ├── paper/
│   └── sapphire/
├── uploads/                       # 上传文件（按年月分子目录）
│   └── YYYY/
│       └── MM/
│           └── <timestamp>-<rand>.<ext>
├── docs/                          # 用户文档（Markdown）
├── code-wiki/                     # 代码设计文档（本目录）
├── .htaccess                      # Apache 伪静态 + 静态缓存规则
├── .gitignore
├── README.md
├── CHANGELOG.md
└── .github/
    └── workflows/
        └── deploy.yml             # GitHub Actions：push 后生成静态并部署 Pages

x-admin/                           # PHP 应用根（= ROOT_PATH）
├── index.php                      # 动态兜底入口（访问未生成页时 404）
├── config.php                     # 常量配置（路径、数据库、安全、时区、版本）
├── build.php                      # CLI/CI 构建脚本：可覆盖常量后 require config
├── LICENSE
├── .htaccess                      # 禁止直接浏览 x-admin 下敏感文件
├── nginx.conf.example             # Nginx 推荐配置示例
│
├── system/                        # 核心类库（= SYSTEM_PATH）
│   ├── bootstrap.php              # 引导：错误显示、require 类、session、全局函数 db/hook/setting
│   ├── helpers.php                # 公共工具函数：e/make_slug/excerpt/flash/gp/post/json_out…
│   ├── pinyin.php                 # 汉字转拼音（3500+ 常用字映射，用于 slug）
│   ├── Database.php               # PDO + SQLite3 单例封装
│   ├── Hook.php                   # 动作/过滤钩子调度器 + 插件加载
│   ├── Auth.php                   # 登录/登出/CSRF/限速/Session
│   ├── Generator.php              # StaticGenerator + XATplHelpers 静态生成核心
│   ├── Markdown.php               # 自带 Markdown 解析器（代码块保护 + 安全 URL）
│   ├── schema.sql                 # 首次安装时导入的 9 张表 DDL
│   └── .htaccess                  # 禁止 HTTP 直接访问 system 目录
│
├── admin/                         # 后台页面（= ADMIN_PATH）
│   ├── _init.php                  # 后台统一入口：require config/bootstrap、鉴权、自动 CSRF、菜单
│   ├── install.php                # 首次安装：建表、写默认管理员和设置、生成一次全站
│   ├── login.php / logout.php     # 登录登出
│   ├── index.php                  # 仪表盘
│   ├── articles.php               # 文章列表
│   ├── article-edit.php           # 文章新增/编辑/复制
│   ├── article-delete.php         # 文章删除
│   ├── pages.php                  # 单页列表
│   ├── page-edit.php              # 单页新增/编辑
│   ├── categories.php             # 分类管理
│   ├── tags.php                   # 标签管理
│   ├── menus.php                  # 导航菜单
│   ├── links.php                  # 友情链接
│   ├── uploads.php                # 上传文件浏览/插入
│   ├── themes.php                 # 主题切换
│   ├── plugins.php                # 插件启用/停用
│   ├── database.php               # 数据概览 + 生成入口
│   ├── db-delete.php              # 清空 9 张表（非删文件）
│   ├── db-download.php            # 下载 xadmin.db 备份
│   ├── settings.php               # 系统设置
│   ├── generate.php               # 全量生成日志页
│   ├── help.php                   # 帮助/版本
│   ├── api/                       # 后台 AJAX API
│   │   ├── csrf.php               # 刷新 CSRF Token
│   │   ├── tag.php                # 标签搜索 + 即时新增
│   │   ├── upload.php             # 文件上传
│   │   └── preview.php            # Markdown 预览
│   └── assets/
│       ├── admin.css              # 后台样式
│       └── admin.js               # 后台交互脚本
│
├── themes/                        # 前台主题（= THEMES_PATH）
│   ├── default/
│   ├── paper/
│   └── sapphire/
│       ├── manifest.php           # 主题元信息（名称/作者/版本/描述）
│       ├── functions.php          # 主题自定义函数（由 loadThemeFunctions 加载一次）
│       ├── header.php             # 页头模板
│       ├── footer.php             # 页脚模板
│       ├── index.php              # 首页列表模板
│       ├── list.php               # 通用列表模板（回退用）
│       ├── single.php             # 通用详情模板（回退用）
│       ├── category.php           # 分类列表
│       ├── tag.php                # 标签列表
│       ├── article.php            # 文章详情
│       ├── page.php               # 单页详情
│       ├── search.php             # 搜索页壳（search.html 模板来源）
│       ├── 404.php                # 404 页
│       ├── style.css              # 主题样式
│       └── screenshot.jpg         # 后台主题缩略图
│
├── plugins/                       # 插件目录（= PLUGINS_PATH）
│   ├── example/
│   └── auto-slug/
│       ├── manifest.php           # 插件元信息
│       ├── plugin.php             # 插件主文件：Hook::register 挂载回调
│       └── config.php             # 插件私有配置（可选）
│
└── data/                          # 数据目录（= DATA_PATH）
    ├── .htaccess                  # 禁止 HTTP 直接下载 xadmin.db
    └── xadmin.db                  # SQLite3 单文件数据库
```

## 1.3 代码路径约定

### 1.3.1 核心路径常量（8 个）

所有路径常量均在 `x-admin/config.php` 中使用 `if (!defined('XXX')) define('XXX', '...');` 的形式声明，因此 CI 脚本、CLI 构建器、单元测试可以在 `require 'config.php'` 之前预先 `define` 进行覆盖。

| 常量名         | 默认值 / 计算方式                              | 说明                                       |
|----------------|-----------------------------------------------|--------------------------------------------|
| `ROOT_PATH`    | `__DIR__`（即 `x-admin/`）                    | PHP 应用根目录                             |
| `WEB_ROOT`     | `dirname(__DIR__)`（即 `X-admin/`）           | 前端站点根目录，静态 HTML 默认输出到此     |
| `SYSTEM_PATH`  | `ROOT_PATH . '/system'`                       | 核心类库目录                               |
| `ADMIN_PATH`   | `ROOT_PATH . '/admin'`                        | 后台页面目录                               |
| `DATA_PATH`    | `ROOT_PATH . '/data'`                         | SQLite 数据库存放目录                      |
| `THEMES_PATH`  | `ROOT_PATH . '/themes'`                       | 前台主题目录                               |
| `PLUGINS_PATH` | `ROOT_PATH . '/plugins'`                      | 插件目录                                   |

### 1.3.2 两个可覆盖输出常量

| 常量名         | 默认值                 | 说明                                                                 |
|----------------|------------------------|----------------------------------------------------------------------|
| `CONTENT_PATH` | 默认等于 `WEB_ROOT`    | 静态 HTML（index/article/category/tag/page/search/sitemap/rss/robots/search-index）的输出根目录。CI 可改为 `dist/`。 |
| `UPLOADS_PATH` | 默认 `WEB_ROOT . '/uploads'` | 上传文件保存目录，CI 构建时可与 `CONTENT_PATH` 同步改变。            |

### 1.3.3 覆盖机制

```php
// 示例：build.php 或 CI 脚本
define('SITE_URL', 'https://example.com');
define('CONTENT_PATH', __DIR__ . '/../dist');   // 覆盖默认 WEB_ROOT
define('UPLOADS_PATH', __DIR__ . '/../dist/uploads');
require __DIR__ . '/config.php';                // config.php 内部因 !defined 不会重定义
```

### 1.3.4 include 路径约定（3 种）

为确保项目目录被改名、迁移后仍能正确加载，系统统一使用 `__DIR__` 相对路径，绝不依赖 `include_path`。

1. **后台常规页面**（如 `admin/article-edit.php`）：向上一级到 ROOT_PATH：
   ```php
   require __DIR__ . '/../config.php';
   require __DIR__ . '/_init.php';
   ```
2. **admin/api 接口**（如 `admin/api/upload.php`）：向上两级到 ROOT_PATH：
   ```php
   require __DIR__ . '/../../config.php';
   require __DIR__ . '/../_init.php';
   ```
3. **根入口文件**（`x-admin/index.php`、`x-admin/build.php`）：同级：
   ```php
   require __DIR__ . '/config.php';
   ```

## 1.4 请求生命周期（后台）

以访问 `admin/article-edit.php?id=123` 为例，完整 7 步流程：

1. **入口加载 config**：
   ```php
   // article-edit.php
   require __DIR__ . '/../config.php';     // 定义 8 个路径常量、数据库、安全、时区、版本
   require __DIR__ . '/_init.php';         // 统一引导 + 鉴权
   ```
2. **_init.php → bootstrap**：`_init.php` 首行 `require SYSTEM_PATH . '/bootstrap.php'`，引导过程：
   - 按 `DEBUG_MODE` 切换 `error_reporting` / `display_errors`：生产模式屏蔽一切 Notice/Warning 输出，避免泄露路径；
   - 手动 `require` 六个核心类：`Database.php / Hook.php / Auth.php / Generator.php / Markdown.php / helpers.php / pinyin.php`；
   - 启动 Session：`session_name(SESSION_NAME)` + `session_set_cookie_params(['httponly'=>true, 'secure'=>HTTPS_DETECTED, 'samesite'=>'strict'])`；
   - 首次调用 `db()` 时执行 `Database::connect(DB_FILE)` 建立 PDO 连接并设置 ERRMODE/FETCH/WAL 等属性；
   - 首次调用 `hook()` 时 `Hook::loadPlugins()` 读取 `settings.enabled_plugins` JSON，逐目录 `include plugin.php` 注册回调；
   - 首次调用 `setting()` 时一次性 `SELECT k,v FROM settings` 写入全局 `$XA_SETTINGS_CACHE` 数组，后续调用不再查库。
3. **_init.php 鉴权 + 自动 CSRF**：
   - `Auth::requireLogin()`：未登录则 `302 Location: login.php?redirect=<currentUrl>`；
   - `if ($_SERVER['REQUEST_METHOD'] === 'POST') Auth::csrfGuard();`：POST 请求统一校验 `X-CSRF-Token` 头或 `_token` 字段。
4. **全局变量与菜单初始化**：
   - `$CURRENT_USER = Auth::user();` 供页面内显示头像/角色；
   - 构建 `$admin_menu` 数组（12 项：仪表盘/文章/单页/分类/标签/导航菜单/友情链接/文件上传/主题/插件/数据库/系统设置）；
   - 准备 `admin_head()` / `admin_foot()` / `show_flash()` / `is_active()` 等模板函数。
5. **页面业务**：`article-edit.php` 根据 `id/edit/copy` 模式查询旧数据、构建表单、处理上传封面等。
6. **POST 处理 → 触发静态生成**：
   - 校验标题必填、`make_slug`、`md_to_html` 转换；
   - `db()->insert()` / `db()->update()` 写入 `contents` 表，更新 `content_tags` 关联；
   - 记录 `$oldSlug / $oldCat / $oldTags`，调用 `StaticGenerator::generateContent($id, $oldSlug, $oldCat, $oldTags)` 做**增量**生成：文章详情页 + 新旧分类归档 + 新旧标签归档 + 首页 + 上一篇/下一篇详情页 + sitemap/rss/search-index；
   - 或删除时调用 `StaticGenerator::deleteContent($row)` 删除文件并重建受影响列表页。
7. **渲染 HTML**：PRG 模式下通常 `redirect` 回列表/编辑页后由 GET 请求渲染；最终输出骨架：
   ```php
   admin_head('编辑文章');
   show_flash();
   // …… 页面主体表单 ……
   admin_foot();
   ```

## 1.5 静态生成生命周期

静态生成统一由 `StaticGenerator` 类完成，典型调用：`(new StaticGenerator())->generateAll()` 或 `generateContent($id,...)`。整体分 3 大步：

1. **构造初始化**：
   ```php
   public function __construct() {
       $this->theme      = setting('theme') ?: DEFAULT_THEME;
       $this->perPage    = (int)(setting('posts_per_page') ?: 10);
       $this->site       = [
           'title'       => setting('site_title'),
           'description' => setting('site_description'),
           'keywords'    => setting('site_keywords'),
           'url'         => setting('site_url') ?: SITE_URL,
           'icp'         => setting('site_icp'),
           'footer'      => setting('site_footer'),
       ];
       $this->buildNav();         // 读 menus 表；若空则回退到分类列表当导航
       $this->links = db()->all("SELECT * FROM links WHERE status=1 ORDER BY sort ASC, id ASC");
       $this->assetsDir = 'assets/' . $this->theme;
   }
   ```

2. **render($tpl, $vars, $depth)**：模板渲染统一入口。
   - 计算相对根路径 `$base`：`depth=0 → '.'`（首页/search 等根级文件），`depth=1 → '..'`（article/category/tag/page 一级目录），分页 `page/N` 则深度再 +1；
   - 所有 `asset/css/js/image` 均使用 `$base . '/assets/...'` 拼接，**资源绝不绑定域名**，方便部署到任意子路径或 CDN；
   - 注入主题辅助对象 `XATplHelpers $t`，以及 `$site / $nav / $links / $assetsDir / $base` 公共变量；
   - `loadThemeFunctions(THEMES_PATH.'/'.$theme.'/functions.php')` 只加载一次（静态变量去重）；
   - 模板回退：请求 `article` 若不存在则回退 `single`；`category/tag` 回退 `list`；所有缺失回退 `404`；
   - 使用 `ob_start()` + `extract($vars, EXTR_SKIP)` + `include header.php` + `include $tpl.php` + `include footer.php` 捕获 HTML；
   - 应用过滤钩子 `hook()->filter('static.html', $html, compact('tpl','vars','depth'))`，插件可对最终 HTML 做 CDN 替换、字数统计、插入统计代码等；
   - 若 `HTML_MINIFY` 为 true，执行 HTML 空白压缩（保留 `<pre>/<textarea>`）。

3. **writeFile($path, $html)**：
   - `$path = CONTENT_PATH . '/article/slug.html'`；
   - `safe_path()` 校验文件名中不允许 `/../` 穿越；
   - `mkdir(dirname($path), 0755, true)` 递归建目录；
   - `file_put_contents(LOCK_EX)` 原子写入；
   - 返回写入字节数，失败触发 `generate.error` 动作钩子。

## 1.6 模块依赖图

```text
+-----------------------------+
|       config.php            |  定义 8 路径常量 / DB / 安全 / 时区 / 版本
+-------------+---------------+
              | require
              ▼
+-----------------------------+
|      bootstrap.php          |  DEBUG_MODE→错误显示；手动 require 6 类；session；
|                             |  全局函数 db()/hook()/setting() 惰性单例
+------+--------+-------+-----+
       |        |       |
       ▼        ▼       ▼
+----------+  +------+  +----------+
| Database |  | Hook |  |   Auth   |
+----+-----+  +---+--+  +-----+----+
     |            |            |
     |       注册/触发         | 登录鉴权/CSRF
     ▼            ▼            ▼
+-------------------------------------------------+
|           admin 下 CRUD 页面 + API              |
|  articles/categories/tags/menus/links/...       |
+-------------+----------------------+------------+
              |                      |
              | 增/删/改后调用       | 模板渲染
              ▼                      ▼
   +----------------+     +----------------------------------+
   | helpers.php    |     |        StaticGenerator           |
   | Markdown.php   |----▶|  render() → include header/主体/  |
   | pinyin.php     |     |  footer + Hook filter → writeFile |
   +----------------+     +---------------+------------------+
                                        |
                                        ▼
                          静态 HTML 产物（CONTENT_PATH）
                      index.html · article/*.html · category/*
                      tag/* · page/* · search.html · sitemap.xml
                      rss.xml · robots.txt · search-index.json
```

依赖关系解读：

- `config.php` 是所有 PHP 文件的根依赖，任何代码必先定义常量；
- `bootstrap.php` 同时装配 `Database/Hook/Auth` 三大基础类与三个辅助模块 `helpers/Markdown/pinyin`；
- `admin/*` 页面组合以上模块完成 CRUD，并在数据变更时根据影响范围调用 `generateAll / generateContent / deleteContent`；
- `StaticGenerator` 内部通过 PHP 原生 `include` 加载 `themes/<theme>/*.php` 产出纯 HTML；
- 最终产物完全脱离 PHP，可被任意 HTTP 服务器或静态托管平台直接服务。
