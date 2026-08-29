# 06 - 主题模板系统

## 6.1 主题目录约定

每个主题 = `themes/` 下一个子目录；目录名 = 主题 slug（系统内部唯一标识）。

**必含文件**（缺少会导致主题无法被后台识别或渲染异常）：

| 文件 | 作用 | 缺失行为 |
|------|------|----------|
| `manifest.php` | 主题元信息描述 | 后台 themes.php 扫描时跳过该主题 |
| `header.php` | 页面头部（DOCTYPE / meta / nav 等） | 渲染时不包含头部，页面缺少 `<head>` |
| `footer.php` | 页面底部（版权 / ICP / 友链 / 脚本等） | 渲染时不包含底部，页面缺少 `</body>` 闭合上下文 |

**其余模板文件**为可选，系统内置模板回退链（见 6.4 节）保证即使只有 3 个必含文件也能正常出页。

### 完整目录结构树

```
themes/
  └── {slug}/                       主题 slug = 目录名
       ├── manifest.php             主题描述（必填）
       ├── functions.php            主题自定义函数 + 钩子注册（可选）
       ├── header.php               页面头部模板（必填）
       ├── footer.php               页面底部模板（必填）
       ├── index.php                首页模板
       ├── list.php                 通用列表模板（分类/标签回退目标）
       ├── single.php               通用详情模板（文章/单页回退目标）
       ├── category.php             分类归档模板
       ├── tag.php                  标签归档模板
       ├── article.php              文章详情模板
       ├── page.php                 单页详情模板
       ├── search.php               搜索页模板
       ├── 404.php                  404 页模板
       ├── style.css                全站样式（必填，资源拷贝时自动复制）
       ├── screenshot.jpg           主题预览截图（建议 1200x800，后台展示）
       ├── js/                      （可选）主题自定义 JS
       ├── img/                     （可选）主题图片资源
       └── fonts/                   （可选）主题字体文件
```

---

## 6.2 manifest.php 主题描述

`manifest.php` 是一个纯 PHP 文件，`return` 一个关联数组，描述主题的身份信息。后台 `themes.php` 读取所有主题目录下的该文件，展示为可激活卡片列表。

### manifest.php 字段清单

| 字段 | 类型 | 必填 | 说明 |
|------|------|------|------|
| `name` | string | 是 | 主题显示名称（中文），用于后台卡片标题 |
| `slug` | string | 是 | 主题 slug，应与目录名一致 |
| `version` | string | 是 | 语义化版本号，如 `1.0.0` |
| `author` | string | 是 | 作者名 |
| `homepage` | string | 是 | 主题主页或作者主页 URL |
| `description` | string | 是 | 一句话介绍主题风格与适用场景 |
| `screenshot` | string | 是 | 预览截图相对路径（相对于主题目录本身），一般为 `screenshot.jpg` |

### default 主题 manifest.php 代码示例

```php
<?php
// X-admin 主题描述文件
return [
    'name'        => '默认主题',
    'slug'        => 'default',
    'version'     => '1.0.0',
    'author'      => 'X-admin',
    'homepage'    => 'https://github.com/',
    'description' => 'X-admin 官方默认主题，简洁现代，响应式布局，适合博客与内容站。',
    'screenshot'  => 'screenshot.jpg',
];
```

### 后台 themes.php 读取流程

1. 遍历 `THEMES_PATH` 下所有一级子目录；
2. 对每个目录尝试 `include manifest.php`，拿到关联数组；
3. 校验数组必含字段有效（非空字符串）；
4. 读取 `screenshot` 路径，拼接为可在后台展示的预览图 URL；
5. 结合 `setting('theme', DEFAULT_THEME)` 判断当前激活状态，展示「已激活」徽章或「激活」按钮；
6. 点击激活，`set_setting('theme', $slug)`，调用 `generateAll()` 全量重新渲染。

---

## 6.3 主题 functions.php

### 加载时机与保证

`functions.php` 的加载发生在 `StaticGenerator::render()` 方法内部，通过类静态属性 `self::$themeFnLoaded` 标志位保证整个请求生命周期只 `include` 一次：

```php
// 伪代码
if (!self::$themeFnLoaded && is_file(THEMES_PATH.'/'.$theme.'/functions.php')) {
    include THEMES_PATH.'/'.$theme.'/functions.php';
    self::$themeFnLoaded = true;
}
```

这避免了在 `generateAll()` 循环渲染上百篇文章时，重复声明函数导致 PHP Fatal error「Cannot redeclare function」，也避免重复注册同一钩子监听器。

### 三大用途

1. **注册主题级钩子**：最常见用途，挂载 `theme.header` / `theme.footer` / `static.html` 等钩子，在模板输出前后注入代码。
2. **注册主题自定义函数**：定义仅该主题需要的辅助函数（如 `my_theme_avatar()`、`my_theme_related_posts()`），供各模板文件调用。
3. **修改默认变量**：通过 `static.html` Filter 钩子对最终渲染后的 HTML 做二次加工（如插入 banner、替换文案、修改图片 CDN 地址）。

### 示例：functions.php 注册 theme.footer 输出统计脚本

```php
<?php
// themes/default/functions.php

// 在每个页面的 </body> 前输出百度统计 / Google Analytics 代码
xa_hook('theme.footer', function (&$p) {
    echo "\n<!-- 主题自定义：百度统计 -->\n";
    echo "<script>\n";
    echo "var _hmt = _hmt || [];\n";
    echo "(function() {\n";
    echo "  var hm = document.createElement('script');\n";
    echo "  hm.src = 'https://hm.baidu.com/hm.js?xxxxxxxxxxxxxxxx';\n";
    echo "  var s = document.getElementsByTagName('script')[0];\n";
    echo "  s.parentNode.insertBefore(hm, s);\n";
    echo "})();\n";
    echo "</script>\n";
});

// 还可定义主题专用函数，在模板里直接调
if (!function_exists('my_theme_badge')) {
    function my_theme_badge($text) {
        return '<span class="badge">' . htmlspecialchars($text) . '</span>';
    }
}
```

---

## 6.4 模板回退链

系统按页面类型查找「body 模板」，找不到时按以下顺序回退到更通用的模板：

### 列表类页面（category / tag）

```
category/{slug}.html  渲染时查找
    ├── category.php    （命中则用）
    └── 不存在 → 回退 list.php

tag/{slug}.html  渲染时查找
    ├── tag.php         （命中则用）
    └── 不存在 → 回退 list.php
```

### 详情类页面（article / page）

```
article/{slug}.html  渲染时查找
    ├── article.php   （命中则用）
    └── 不存在 → 回退 single.php

page/{slug}.html  渲染时查找
    ├── page.php      （命中则用）
    └── 不存在 → 回退 single.php
```

### 终极回退

如果连 `list.php`（列表类）或 `single.php`（详情类）都不存在，则查找并使用 `404.php`；若 `404.php` 也没有，则输出一段最小 HTML（「Template missing」提示）。

### header / footer 的独立处理

`header.php` 和 `footer.php` 不在回退链中：有则 `include`，没有则跳过。建议始终提供这两个文件，否则最终 HTML 将缺少 `<head>` 引入的 CSS / JS 或 `</body>` 结构。

---

## 6.5 模板变量完整清单

渲染模板前，系统执行 `extract($vars)` 将以下变量注入到模板作用域。

| 变量名 | 类型 | 可用页面 | 说明 |
|--------|------|----------|------|
| `$site` | array | 所有 | 站点全局信息：`{title, description, keywords, url, icp, footer, status, version, links}`，其中 `url` 已按深度转为相对路径，`links` 是友情链接数组 |
| `$nav` | array | 所有 | 渲染后的导航菜单数组，每项 `{id, name, url, target, parent_id, sort, status}`，`url` 已按当前深度转为相对路径 |
| `$title` | string | 所有 | 本页 `<title>` 文本，分类/标签页已拼接「第 N 页」后缀 |
| `$assets` | string | 所有 | `$base/assets/{theme}` 拼接后的相对路径，用于快速引用主题资源 |
| `$theme` | string | 所有 | 当前激活主题的 slug 字符串（如 `default`、`paper`） |
| `$year` | string | 所有 | `date('Y')` 当前年份，用于版权年份等场景 |
| `$t` | object | 所有 | `XATplHelpers` 实例，提供一系列 URL 生成辅助方法 |
| `$type` | string | 所有 | 页面类型字符串：`index` / `category` / `tag` / `article` / `page` / `search` |
| `$items` | array | 列表类 | 列表页文章数组，每篇含 DB 原始字段 + `tags` 附加 + `cat_name` + `cat_slug` |
| `$item` / `$content` | object | 详情类 | 详情页当前文章/单页行，含 `content_html`（已渲染 Markdown 的 HTML） |
| `$category` | object | 分类列表页 | 当前分类行 `{id,name,slug,description,parent_id,sort}` |
| `$tag` | object | 标签列表页 | 当前标签行 `{id,name,slug}` |
| `$author` | object | 文章详情页 | 作者信息 `{nickname, username}` |
| `$prev` / `$next` | object / null | 文章详情页 | 按发布时间排序的上下邻居，含 `{slug, title}`，首尾文章时对应为 null |
| `$page` / `$pages` | int | 带分页的页面 | 当前页码 / 总页数，首页、分类、标签、列表均可用 |

### XATplHelpers（$t）方法表

```php
$t->asset('style.css');        // 生成 $base/assets/{theme}/style.css 相对路径
$t->article($slug);            // 生成文章 $base/article/{$slug}.html
$t->category($slug, $page=1);  // 生成分类 $base/category/{$slug}[-{$page}].html
$t->tag($slug, $page=1);       // 生成标签 $base/tag/{$slug}[-{$page}].html
$t->page($slug);               // 生成单页 $base/page/{$slug}.html
$t->home($page=1);             // 生成首页 $base/[index-{$page}].html
$t->pager($page, $pages);      // 输出分页导航 HTML
```

### 项目历史教训：foreach 循环变量名污染

**必须**在 `header.php` 遍历导航菜单时使用 `$navItem` 而非 `$item`：

```php
<!-- 正确写法 -->
<?php foreach($nav as $navItem): ?>
  <a href="<?= e($navItem['url']) ?>"><?= e($navItem['name']) ?></a>
<?php endforeach; ?>

<!-- 错误写法：会污染详情页 $item 变量 -->
<?php foreach($nav as $item): ?>
  ...
<?php endforeach; ?>
```

因为 PHP 的 `foreach` 默认会保留最后一次循环的值在 `$item` 中，后续 `single.php` / `article.php` 直接使用 `$item` 渲染详情时会读到最后一个菜单项而非当前文章对象，导致全站错位。这是项目早期实际踩过的 Bug。

---

## 6.6 模板文件逐个说明

系统定义了 12 个模板文件，每个负责不同页面类型。

### 1. header.php —— 页面统一头部

```
<!DOCTYPE html>
<html lang="zh-CN">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" ...>
  <title><?= e($title) ?></title>
  <meta name="description"  content="<?= e($site['description']) ?>">
  <meta name="keywords"     content="<?= e($site['keywords']) ?>">
  <link rel="stylesheet" href="<?= e($t->asset('style.css')) ?>">
  <?php xa_hook('theme.header', []); ?>
</head>
<body>
  <header class="site-header">
    <div class="brand"><a href="<?= e($t->home()) ?>"><?= e($site['title']) ?></a></div>
    <nav class="site-nav">
      <?php foreach($nav as $navItem): ?>
        <a href="<?= e($navItem['url']) ?>" target="<?= e($navItem['target'] ?? '_self') ?>">
          <?= e($navItem['name']) ?>
        </a>
      <?php endforeach; ?>
    </nav>
  </header>
  <main class="container">
```

### 2. footer.php —— 页面统一底部

```
  </main>
  <footer class="site-footer">
    <p>&copy; <?= $year ?> <?= e($site['title']) ?>  &middot;  <?= e($site['icp']) ?></p>
    <p><?= $site['footer'] ?></p>
    <?php xa_hook('theme.footer', []); ?>
  </footer>
</body>
</html>
```

### 3. index.php —— 首页

```php
<?php include __DIR__ . '/header.php'; ?>
<h1 class="page-title">最新文章</h1>
<section class="post-list">
  <?php foreach($items as $post): ?>
    <article class="post-item">
      <h2><a href="<?= e($t->article($post['slug'])) ?>"><?= e($post['title']) ?></a></h2>
      <div class="post-meta">
        <?= date('Y-m-d', $post['created_at']) ?>
        &middot; 分类：<a href="<?= e($t->category($post['cat_slug'])) ?>"><?= e($post['cat_name']) ?></a>
      </div>
      <p><?= e($post['excerpt']) ?></p>
    </article>
  <?php endforeach; ?>
</section>
<?= $t->pager($page, $pages) ?>
<?php include __DIR__ . '/footer.php'; ?>
```

### 4. list.php —— 通用列表（分类/标签回退目标）

与 index.php 结构类似，但头部带分类/标签信息：

```php
<?php include __DIR__ . '/header.php'; ?>
<?php if (isset($category)): ?>
  <h1><?= e($category['name']) ?></h1>
  <?php if ($category['description']): ?>
    <p class="desc"><?= e($category['description']) ?></p>
  <?php endif; ?>
<?php elseif (isset($tag)): ?>
  <h1>#<?= e($tag['name']) ?></h1>
<?php endif; ?>
<section class="post-list">
  <?php foreach($items as $post): ?>
    ...同 index.php 列表项...
  <?php endforeach; ?>
</section>
<?= $t->pager($page, $pages) ?>
<?php include __DIR__ . '/footer.php'; ?>
```

### 5. single.php —— 通用详情模板

文章/单页回退的通用模板，包含完整元信息：

```php
<?php include __DIR__ . '/header.php'; ?>
<article class="post-detail">
  <h1><?= e($item['title']) ?></h1>
  <div class="meta">
    作者：<?= e($author['nickname']) ?>
    &middot; 日期：<?= date('Y-m-d', $item['created_at']) ?>
    <?php if (!empty($item['cat_name'])): ?>
      &middot; 分类：<a href="<?= e($t->category($item['cat_slug'])) ?>"><?= e($item['cat_name']) ?></a>
    <?php endif; ?>
    <?php if (!empty($item['tags'])): ?>
      &middot; 标签：
      <?php foreach($item['tags'] as $tg): ?>
        <a href="<?= e($t->tag($tg['slug'])) ?>">#<?= e($tg['name']) ?></a>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
  <div class="article-content">
    <?= $item['content_html'] ?>
  </div>
  <nav class="post-nav">
    <?php if ($prev): ?>
      <a class="prev" href="<?= e($t->article($prev['slug'])) ?>">&larr; <?= e($prev['title']) ?></a>
    <?php endif; ?>
    <?php if ($next): ?>
      <a class="next" href="<?= e($t->article($next['slug'])) ?>"><?= e($next['title']) ?> &rarr;</a>
    <?php endif; ?>
  </nav>
</article>
<?php include __DIR__ . '/footer.php'; ?>
```

### 6. category.php —— 分类归档页

与 list.php 类似但可定制分类专属头部、子分类树展示、分类 banner 等。

### 7. tag.php —— 标签归档页

与 list.php 类似但可定制标签云、热门标签等。

### 8. article.php —— 文章详情页

与 single.php 几乎一致，可独立定制布局：如文章页加 TOC 目录、广告位、相关文章等。

### 9. page.php —— 单页详情页

与 single.php 的区别：**没有作者、分类、标签、prev/next 邻居导航**，适合「关于」「联系」等独立页面。

### 10. search.php —— 搜索页

全前端搜索，模板含输入框 `<input id="keyword">` + 结果容器 `<div id="results">` + 脚本加载 `search-index.json`。脚本逻辑：fetch JSON 缓存 → oninput 遍历匹配 title/category/tags/excerpt/text → 排序渲染 `<a href=./url>` 链接列表。

### 11. 404.php —— 找不到页面

输出 404 大标题 + 「抱歉，页面不存在」文案 + 「← 返回首页」链接。

### 12. style.css —— 全站样式

不通过 PHP 渲染，直接作为静态资源复制。每个主题通过不同的 `style.css` 实现视觉差异化。

---

## 6.7 资源拷贝机制

### StaticGenerator::copyAssets()

生成静态页的早期阶段，系统将主题目录下的静态资源批量复制到 `CONTENT_PATH/assets/{theme}/`：

| 复制来源 | 目标路径 | 说明 |
|----------|----------|------|
| `themes/{slug}/style.css` | `CONTENT_PATH/assets/{theme}/style.css` | 必复制，即使文件存在也覆盖 |
| `themes/{slug}/js/`（递归） | `CONTENT_PATH/assets/{theme}/js/` | 存在目录才复制 |
| `themes/{slug}/img/`（递归） | `CONTENT_PATH/assets/{theme}/img/` | 存在目录才复制 |
| `themes/{slug}/fonts/`（递归） | `CONTENT_PATH/assets/{theme}/fonts/` | 存在目录才复制 |

复制使用 `rcopy()` 辅助函数（递归目录拷贝）。

### 模板中引用资源的两种推荐写法

```php
<!-- 写法 A：通过 $t->asset()（推荐） -->
<link rel="stylesheet" href="<?= e($t->asset('style.css')) ?>">

<!-- 写法 B：直接拼接 $assets -->
<link rel="stylesheet" href="<?= e($assets) ?>/style.css">
```

两种写法结果完全一致。

---

## 6.8 渲染深度与相对路径

### 深度计算规则

`StaticGenerator` 按生成文件所在子目录深度传入 `$depth` 参数给渲染器：

| 生成文件位置 | 深度 depth | 生成的 $base |
|-------------|-----------|-------------|
| `index.html`、`search.html`、`sitemap.xml`、`rss.xml`、`robots.txt` | 0 | `.`（当前目录） |
| `article/{slug}.html`、`category/{slug}.html`、`tag/{slug}.html`、`page/{slug}.html` | 1 | `..`（父目录） |

### 为什么不用绝对路径？

因为静态站可能部署在子路径下（如 `https://user.github.io/repo/`），绝对路径 `/` 会指向站点根而非项目子路径。全部用相对路径即可无需配置 base 前缀，一份构建产物可同时部署到任意路径。

### 同一模板适应多深度的关键

系统的 `XATplHelpers` 在构造时接收 `$depth`，内部所有 URL 生成方法都自动拼接正确的 `$base`。因此主题开发者不需要为不同深度维护两份 header.php：

- 首页渲染时 `$t->article('hello')` 得到 `./article/hello.html`
- 文章页渲染时 `$t->article('world')` 得到 `../article/world.html`
- `$nav` 数组、`$site['url']`、`$site['links']` 的 URL 在注入模板前也都按深度统一转换。

---

## 6.9 内置三套主题差异

项目默认在 `themes/` 中提供三套主题：

| 主题 | slug | 视觉风格 | 典型特征 |
|------|------|----------|----------|
| 默认 | default | 简洁现代博客风 | 紫色渐变 header、卡片式文章列表、响应式两栏 |
| 纸张 | paper | 类印刷品阅读风 | Serif 衬线字体、宽边距、低对比度、长文本可读性强 |
| 蓝宝石 | sapphire | 深蓝商务风 | 深蓝/黑白主色调、极简线条、适合企业官网与文档站 |

三套主题的 `manifest.php` 结构完全相同（仅 slug/description 等描述性字段不同），PHP 模板文件（header.php / index.php / single.php 等）也一字不差，差异全部体现在 `style.css` 和 `screenshot.jpg`。确保切换主题只需换 CSS 即可出完全不同的视觉效果。

### 切换主题完整流程

1. 管理员登录后台，进入「主题」`themes.php`；
2. 扫描到三套主题卡片，点击目标卡片下方「激活」按钮；
3. 后台 POST 执行 `set_setting('theme', 'paper')` 写入 settings 表；
4. 紧接着调用 `(new StaticGenerator())->generateAll()` 全量重新渲染所有页面；
5. 完成后提示「主题切换成功，全站已重新生成」。
