# 安装部署

## 环境要求

| 组件 | 最低版本 | 说明 |
|------|---------|------|
| PHP | 7.4+ | 需开启 PDO_SQLITE、mbstring、json 扩展 |
| Web 服务器 | Nginx / Apache / IIS | 需支持 PHP |
| 操作系统 | Linux / Windows / macOS | 跨平台 |

**推荐 PHP 扩展**（非必须，但建议安装）：
- `curl` — 插件中调用翻译 API
- `openssl` — HTTPS 请求支持
- `intl` — 国际化支持（可选，拼音转写已内置实现）

## 安装步骤

### 1. 获取代码

```bash
git clone https://github.com/xfm0797/X-admin.git
cd X-admin
```

或直接下载 ZIP 包解压到 Web 服务器根目录。

### 2. 目录权限

确保以下目录有写入权限：

```bash
chmod -R 755 x-admin/data/       # 数据库目录
chmod -R 755 x-admin/uploads/    # 上传目录（站点根目录的 uploads/）
chmod -R 755 x-admin/data/cache/ # 缓存目录
```

### 3. 访问后台

浏览器访问 `https://你的域名/x-admin/`，使用默认账号登录：

| 项目 | 值 |
|------|-----|
| 账号 | `admin` |
| 密码 | `admin123` |

> **安全提示**：首次登录后请立即在「系统设置」中修改密码。

### 4. 配置站点信息

进入后台 → 系统设置，修改：
- 站点标题、描述、关键词
- 站点 URL（生成静态文件链接的基准地址）
- 时区、每页文章数等

## 目录结构

```
X-admin/                         # 站点根目录
├── index.html                   # 静态首页（自动生成）
├── sitemap.xml                  # 站点地图（自动生成）
├── rss.xml                      # RSS 订阅（自动生成）
├── search-index.json            # 搜索索引（自动生成）
├── article/                     # 文章静态页（自动生成）
├── category/                    # 分类列表页（自动生成）
├── tag/                         # 标签列表页（自动生成）
├── page/                        # 单页静态页（自动生成）
├── uploads/                     # 上传文件目录
│   └── 2026/08/                 # 按年月归档
├── .github/workflows/           # GitHub Actions 部署配置
│   └── deploy.yml
├── x-admin/                     # 后台程序目录
│   ├── config.php               # 全局配置文件
│   ├── build.php                # 静态构建脚本
│   ├── admin/                   # 后台管理界面
│   │   ├── _init.php            # 后台公共初始化
│   │   ├── index.php            # 后台看板
│   │   ├── article-edit.php     # 文章编辑
│   │   ├── page-edit.php        # 单页编辑
│   │   ├── categories.php       # 分类管理
│   │   ├── tags.php             # 标签管理
│   │   ├── menus.php            # 导航菜单管理
│   │   ├── links.php            # 友情链接管理
│   │   ├── settings.php         # 系统设置
│   │   ├── plugins.php          # 插件管理
│   │   ├── database.php         # 数据库管理
│   │   ├── assets/              # 后台静态资源
│   │   │   ├── admin.css
│   │   │   ├── admin.js
│   │   │   └── markdown-editor.js
│   │   └── api/                 # AJAX 接口
│   │       ├── csrf.php         # CSRF Token 刷新
│   │       ├── tag.php          # 标签创建
│   │       ├── preview.php      # Markdown 预览
│   │       └── upload.php       # 文件上传
│   ├── system/                  # 核心系统
│   │   ├── bootstrap.php        # 启动入口
│   │   ├── Database.php         # 数据库封装
│   │   ├── Auth.php             # 认证与 CSRF
│   │   ├── Generator.php        # 静态生成器
│   │   ├── Hook.php             # 钩子/插件系统
│   │   ├── Markdown.php         # Markdown 解析器
│   │   ├── helpers.php          # 辅助函数
│   │   ├── pinyin.php           # 汉字转拼音表
│   │   └── schema.sql           # 数据库结构定义
│   ├── themes/                  # 主题模板目录
│   │   ├── default/             # 默认主题
│   │   ├── paper/               # 极简博客主题
│   │   └── sapphire/            # 现代企业主题
│   ├── plugins/                 # 插件目录
│   │   ├── example/              # 示例插件
│   │   └── auto-slug/           # 自动 Slug 插件
│   └── data/                    # 数据目录
│       ├── xadmin.db            # SQLite 数据库文件
│       └── cache/               # 缓存目录
└── docs/                        # 文档目录
```

## 配置文件详解

`x-admin/config.php` 核心配置项：

```php
// 站点地址（用于生成静态文件的绝对链接）
define('SITE_URL', 'https://example.com');

// 后台管理路径
define('ADMIN_URL', SITE_URL . '/x-admin');

// 项目根路径（站点根目录）
define('ROOT_PATH', dirname(__DIR__));

// 静态内容输出路径（站点根目录）
define('CONTENT_PATH', ROOT_PATH);

// 上传文件路径
define('UPLOADS_PATH', ROOT_PATH . '/uploads');

// 系统核心目录
define('SYSTEM_PATH', __DIR__ . '/system');
define('ADMIN_PATH', __DIR__ . '/admin');
define('THEMES_PATH', __DIR__ . '/themes');
define('PLUGINS_PATH', __DIR__ . '/plugins');

// 数据库
define('DB_PATH', __DIR__ . '/data/xadmin.db');

// 默认管理员账号
define('DEFAULT_ADMIN', 'admin');
define('DEFAULT_PASS', 'admin123');

// CSRF Token 有效期（秒）
define('CSRF_EXPIRE', 3600);

// 调试模式
define('DEBUG', false);

// 静态生成开关
define('AUTO_GENERATE', true);

// 版本号
define('XA_VERSION', '0.1.6');
```

## Nginx 配置参考

```nginx
server {
    listen 80;
    server_name example.com;
    root /var/www/X-admin;
    index index.html;

    # 静态文件直接访问（不经过 PHP）
    location / {
        try_files $uri $uri/ =404;
    }

    # 后台管理
    location /x-admin/ {
        try_files $uri $uri/ /x-admin/admin/index.php?$query_string;
        location ~ \.php$ {
            fastcgi_pass unix:/var/run/php/php-fpm.sock;
            fastcgi_index index.php;
            include fastcgi_params;
            fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        }
    }

    # 上传文件保护
    location /uploads/ {
        # 禁止执行 PHP
        location ~ \.php$ { deny all; }
    }
}
```

## Apache 配置参考

确保启用了 `mod_rewrite`，在站点根目录 `.htaccess` 中：

```apache
RewriteEngine On

# 后台路由
RewriteRule ^x-admin/?$ x-admin/admin/index.php [L]
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^x-admin/(.+)$ x-admin/admin/$1 [L]
```

## 本地开发

使用 PHP 内置服务器快速启动：

```bash
cd X-admin
php -S localhost:8000
```

访问 `http://localhost:8000/x-admin/` 进入后台。

> 注意：内置服务器下静态生成功能正常，但 URL 重写规则与 Nginx/Apache 不同。
