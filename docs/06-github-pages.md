# GitHub Pages 部署

X-admin 支持 GitHub Actions 自动部署静态站点到 GitHub Pages，实现推送代码后自动构建和发布。

## 架构原理

```
git push → GitHub Actions 触发 → PHP 执行 build.php → 生成静态文件 → 部署到 GitHub Pages
```

核心思路：
- 仓库包含 PHP 后台代码 + 内容数据
- GitHub Actions 在 CI 环境中运行 PHP
- `build.php` 调用 StaticGenerator 生成全量静态文件到 `dist/` 目录
- GitHub Actions 将 `dist/` 内容部署到 Pages

## 配置步骤

### 1. 启用 GitHub Pages

1. 进入 GitHub 仓库 → Settings → Pages
2. Source 选择 **GitHub Actions**

### 2. 工作流文件

项目已内置 `.github/workflows/deploy.yml`：

```yaml
name: Deploy to GitHub Pages

on:
  push:
    branches: [main, master]
  workflow_dispatch:  # 支持手动触发

permissions:
  contents: read
  pages: write
  id-token: write

concurrency:
  group: pages
  cancel-in-progress: true

jobs:
  build:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v4

      - name: Setup PHP
        uses: shivammathur/setup-php@v2
        with:
          php-version: '8.2'
          extensions: pdo_sqlite, mbstring, json

      - name: Build static site
        run: php x-admin/build.php

      - name: Upload artifact
        uses: actions/upload-pages-artifact@v3
        with:
          path: dist

  deploy:
    needs: build
    runs-on: ubuntu-latest
    environment:
      name: github-pages
      url: ${{ steps.deployment.outputs.page_url }}
    steps:
      - name: Deploy
        id: deployment
        uses: actions/deploy-pages@v4
```

### 3. build.php 构建脚本

`x-admin/build.php` 在 CI 环境中执行：

```php
<?php
// 覆盖配置适配 CI 环境
define('SITE_URL', 'https://用户名.github.io/仓库名');
// 或自定义域名
// define('SITE_URL', 'https://your-domain.com');

// 输出到 dist 目录
define('CONTENT_PATH', dirname(__DIR__) . '/dist');

// 上传文件路径（复制已有上传文件到 dist）
define('UPLOADS_PATH', dirname(__DIR__) . '/dist/uploads');

// 加载系统并执行全量生成
require_once __DIR__ . '/config.php';
require_once SYSTEM_PATH . '/bootstrap.php';

// 临时设置 site_url
db()->update('settings', ['val' => SITE_URL], "key_name='site_url'");

// 清空 dist 目录
// ... 清理逻辑 ...

// 执行全量生成
$gen = new StaticGenerator();
$gen->generateAll();

// 复制 uploads 目录到 dist
// ... 复制逻辑 ...
```

### 4. 触发部署

**自动触发**：推送到 `main` 或 `master` 分支时自动执行。

```bash
git add .
git commit -m "更新内容"
git push origin main
```

**手动触发**：GitHub 仓库 → Actions → Deploy to GitHub Pages → Run workflow。

### 5. 查看部署结果

部署完成后访问：
- `https://用户名.github.io/仓库名/`
- 或自定义域名（需在 Pages 设置中配置）

## 自定义域名

### 配置步骤

1. 在域名 DNS 中添加 CNAME 记录：
   ```
   CNAME  your-domain.com  用户名.github.io
   ```

2. 在 GitHub 仓库 → Settings → Pages → Custom domain 中填写域名

3. 修改 `x-admin/build.php` 中的 `SITE_URL`：
   ```php
   define('SITE_URL', 'https://your-domain.com');
   ```

4. 在后台 → 系统设置中修改站点 URL 为 `https://your-domain.com`

5. 推送代码触发重新部署

## 本地构建测试

在本地模拟 CI 构建流程：

```bash
cd X-admin
php x-admin/build.php
```

构建完成后检查 `dist/` 目录：
```bash
ls dist/
# index.html  article/  category/  tag/  sitemap.xml  rss.xml  ...
```

可在本地用 PHP 服务器预览构建结果：
```bash
cd dist
php -S localhost:8000
# 访问 http://localhost:8000
```

## 注意事项

- **数据库文件**：`x-admin/data/xadmin.db` 包含所有内容数据，需提交到仓库
- **上传文件**：`uploads/` 目录中的文件也需提交（GitHub Actions 会复制到 dist）
- **构建时间**：全量生成通常在 10-30 秒内完成
- **免费额度**：GitHub Actions 每月 2000 分钟免费额度，Pages 无限免费
- **分支保护**：建议配置 `main` 分支保护规则，需要 PR 通过后再合并部署
