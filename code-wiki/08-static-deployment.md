# 08 - 静态生成与部署

## 8.1 静态输出目录结构（CONTENT_PATH 下）

`generateAll()` 完整执行后，`CONTENT_PATH` 中出现如下层级：

```
{CONTENT_PATH}/
  ├── index.html                       首页第 1 页
  ├── index-2.html ... index-N.html    首页第 2..N 分页
  ├── article/
  │    ├── {slug1}.html
  │    └── {slug2}.html
  ├── category/
  │    ├── {catslug1}.html             分类第 1 页
  │    └── {catslug1}-2.html           分类第 2..N 分页
  ├── tag/
  │    ├── {tagslug1}.html
  │    └── {tagslug1}-2.html
  ├── page/
  │    └── {pageslug}.html             独立单页
  ├── search.html                      搜索页
  ├── search-index.json                搜索索引
  ├── rss.xml                          RSS 2.0
  ├── sitemap.xml                      站点地图
  ├── robots.txt                       爬虫规则
  ├── assets/{theme}/                  主题资源
  ├── uploads/                         用户上传
  ├── .nojekyll                        Pages 专用
  └── CNAME                            （可选）自定义域名
```

---

## 8.2 全量生成 generateAll() 完整流程

6 步执行链：

1. `prepareDirs()`：mkdir 依次创建 `CONTENT_PATH / article / category / tag / page / assets / assets/{theme}`；
2. `copyAssets()`：复制 `style.css` + `js/img/fonts`（有则递归）到 `assets/{theme}/`；
3. `hook()->fire('static.before', ['scope'=>'all'])`：通知全量生成即将开始；
4. `$safe` 独立 try-catch 依次跑 10 个子任务：generateIndex、generateCategories、generateTags、generateArticles、generatePages、generateSitemap、generateRss、generateRobots、generateSearchIndex、generateSearch。每个子任务失败只记录 `[skip] label: msg` 不中断整体；
5. `hook()->fire('static.after', ['scope'=>'all', 'log'=>&$log])`：生成完成回调，可追加日志；
6. `return $log` 返回所有文件路径 + 跳过信息，用于后台展示。

关键设计：$safe 沙箱确保「一篇文章渲染异常不影响全站其他 99% 页面」。

---

## 8.3 智能增量 generateContent($id, $oldSlug, $oldCatId, $oldTagIds)

逐段完整步骤：

1. 查 contents 行，不存在直接返回；
2. `prepareDirs() + copyAssets()` 确保新主题资源存在；
3. slug 变更时立即 `@unlink(CONTENT_PATH/type/$oldSlug.html)` 删除旧文件；
4. `status=published` 则 `writeSingle` 生成详情页；否则删除已有详情（下线）；
5. 再次 `$safe` 独立 try-catch 逐个重建：
   - `generateIndex()` 首页列表 + 分页；
   - 若是 article 类型：
     a. `generateCategories($newCatId)` 新分类；
     b. 旧分类 ≠ 新分类 → `generateCategories($oldCatId)`；
     c. 当前标签逐个 `generateTags(tid)`；
     d. 被移除标签（`array_diff(old,cur)`）逐个 `generateTags(oldTid)`；
     e. `regenerateNeighbors($row)` 重写 prev/next 两篇邻居；
   - `generateSitemap / generateRss / generateSearchIndex`；
6. 返回 `$log`。

一次典型保存约重建：1 首页 + 1~2 分类 + 0~N 标签 + 2 邻居 + 3 SEO 文件，远小于全量。

---

## 8.4 删除清理 deleteContent($row)

步骤：
1. `prepareDirs()`；
2. `glob(dir/slug*.html)` 全部 `unlink`（含分页变体）；
3. `$safe` 重建：`generateIndex`、article 类型重建分类、标签全量 `generateTags()`（content_tags 已删无法精准定位）、`regenerateNeighbors(row, true)`（删除模式跳过自身端点）、sitemap/rss/search-index。

---

## 8.5 分页文件清理机制

`cleanPagination($dir, $prefix, $keepPages)`：匹配 `prefix-(\d+).html`，提取数字大于 `keepPages` 的删除。场景：文章总数减少或 posts_per_page 调大后总页数从 10 → 6，清理 `index-7.html ~ index-10.html` 等残留僵尸页面。

---

## 8.6 CLI 构建：build.php

### 运行方式

```bash
php x-admin/build.php
SITE_URL=https://foo.github.io/blog php x-admin/build.php
OUTPUT_DIR=public php x-admin/build.php
```

### 完整 6 步代码流程

1. **CLI-only 校验**：`PHP_SAPI !== 'cli'` → HTTP 403 + exit，防止 web 访问泄露构建细节；
2. **解析 OUTPUT_DIR**：绝对/相对路径转换；安全校验 `$outputAbs !== $repoRoot && !== __DIR__`，禁止输出到仓库根或代码目录，防误删源码；
3. **读取 SITE_URL**：读环境变量，默认 `http://localhost`；
4. **require config.php 之前覆盖路径常量**：
   ```php
   define('SITE_URL',     $siteUrl);
   define('CONTENT_PATH', $outputAbs);
   define('UPLOADS_PATH', $outputAbs . '/uploads');
   require_once __DIR__.'/config.php';
   require_once SYSTEM_PATH.'/bootstrap.php';
   ```
5. **加载系统+数据库**，bootstrap 完成后即可使用 `db()` / `setting()` / `hook()`；
6. **执行构建子步骤**：
   - 清空旧 dist/（`rrmdir` 递归删除），避免残留旧文件；
   - **临时 set_setting site_url**：RSS 和 sitemap 需要绝对路径，构建前覆盖为 CI/用户值，构建后恢复原值，不污染 DB；
   - `new StaticGenerator()->generateAll()` 实际生成；
   - 恢复 site_url 原值（即使 CI 临时 DB 也保持干净）；
   - `rcopy` 仓库 uploads/ 到 dist/uploads/；
   - `touch .nojekyll`；
   - 打印部署提示。

### 为何要临时写 site_url setting？

`StaticGenerator` 构造时 `$this->site['url'] = setting('site_url', SITE_URL)`，RSS 和 sitemap 规范必须是绝对 URL。本地 build 完 restore DB 原值不残留；CI 环境数据库副本是一次性的，但仍保留此操作保持一致性。

---

## 8.7 GitHub Pages 自动部署：deploy.yml

双阶段 jobs（build → deploy）。

### Workflow 顶层

```yaml
on:
  push:
    branches: [main, master]
  workflow_dispatch:                 # 手动触发
permissions:
  contents: read
  pages: write
  id-token: write
concurrency:
  group: pages
  cancel-in-progress: true           # 同时间只一个部署在跑
```

### job1: build（ubuntu-latest）

6 个 steps：
1. `actions/checkout@v4` 拉代码；
2. `shivammathur/setup-php@v2` → PHP 8.2 + pdo_sqlite/mbstring/fileinfo，coverage=none；
3. pages compute url：bash 脚本判断 `OWNER.github.io`（用户站 url=`https://owner.github.io`）vs 普通项目站（url=`https://owner.github.io/repo`），写入 `$GITHUB_OUTPUT`；
4. `env SITE_URL = pages.outputs.url` → `run: php x-admin/build.php`（输出到 `./dist`）；
5. `actions/configure-pages@v5` 配置 Pages；
6. `actions/upload-pages-artifact@v3 path=./dist` 打包整个 dist/。

### job2: deploy

```yaml
deploy:
  needs: build
  runs-on: ubuntu-latest
  environment:
    name: github-pages
    url: ${{ steps.deployment.outputs.page_url }}
  steps:
    - uses: actions/deploy-pages@v4
      id: deployment
```

### 用户自定义域名两种方式

- **选项 A**：仓库 Settings → Pages → Custom domain 直接填，GitHub 自动在 Pages 环境建立 CNAME 记录；
- **选项 B**：在 dist/ 放一行域名的 `CNAME` 文件，可写在 build.php 末尾 `file_put_contents` 步骤，或将 CNAME 放到仓库 data/ 目录 build 时复制。

---

## 8.8 其他部署平台（通用）

dist/ 是纯静态文件集合（HTML/CSS/JS/图片/XML），无任何 PHP/动态依赖：

| 平台 | Build Command | Publish Directory | 备注 |
|------|--------------|-------------------|------|
| Netlify | `php x-admin/build.php` | `dist` | 构建镜像自带 PHP 8.x |
| Vercel | `php x-admin/build.php` | `dist` | 选 PHP runtime 或自定义 image |
| 对象存储 OSS/COS/S3 | 本地/CI 执行构建 | 同步 dist/ 到 bucket | 开静态网站托管 + CDN |
| Nginx/Apache 虚拟主机 | 本地执行构建 | dist/ 内容（非 x-admin/）作为 DocumentRoot | 不要把 x-admin/ 暴露到公网 |

### 后台管理部署注意事项

管理后台 x-admin/ 不在 dist/ 发布物里；如需在线管理可另开子域名（如 `admin.example.com`）指向服务器 x-admin/ 目录，配合 Nginx `allow 管理员IP; deny all;` 或 BasicAuth 二次保护。

---

## 8.9 搜索工作流（全前端）

两阶段：
1. **generateSearchIndex()**：遍历所有 published 文章/单页，写入 search-index.json，每条含 `{title, url, date, category, tags[], excerpt, text(前800字纯文本)}`；
2. **generateSearch()**：渲染 search.php 模板，含 `<input id="keyword">` 输入框 + `<div id="results">` 容器 + 脚本：页面加载 `fetch('./search-index.json')` 缓存，用户 oninput 时遍历匹配 title/category/tags/excerpt/text，按命中权重排序，渲染 `<a href="./${url}">` 链接列表。

search.html 和 search-index.json 都位于根深度（depth=0），相对路径 `./article/hello.html` 正确。

---

## 8.10 RSS + Sitemap + Robots

- **RSS 2.0**：20 篇最新已发布文章；channel 用 site_title/绝对 site_url/site_description；item 含 title + link(绝对) + description + pubDate（RFC 822 date('r')）；
- **Sitemap.xml**：首页（priority=1.0 changefreq=daily）+ 所有 article（priority=0.8）+ 所有 category（priority=0.6）+ 所有 tag（priority=0.5）+ 所有 page，URL 均为绝对路径；
- **Robots.txt**：三行 `User-agent: *` / `Allow: /` / `Sitemap: {base}/sitemap.xml`，末尾绝对 Sitemap 路径供搜索引擎自动发现。

