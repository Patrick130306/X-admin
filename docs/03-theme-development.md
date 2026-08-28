# 主题开发

X-admin 使用原生 PHP 模板引擎，主题位于 `x-admin/themes/` 目录下，每个主题一个子目录。

## 主题目录结构

```
x-admin/themes/your-theme/
├── manifest.php          # 主题描述文件（必须）
├── screenshot.png        # 主题预览图（必须，400x300 推荐）
├── header.php            # 公共头部模板
├── footer.php           # 公共底部模板
├── index.php             # 首页/文章列表页
├── article.php           # 文章详情页
├── page.php              # 单页模板
├── category.php          # 分类列表页（可选，缺省用 index.php）
├── tag.php               # 标签列表页（可选，缺省用 index.php）
├── search.php            # 搜索页
├── 404.php               # 404 页面（可选）
├── style.css             # 主题样式表
├── script.js             # 主题脚本（可选）
└── assets/               # 主题静态资源目录（可选）
    ├── images/
    └── fonts/
```

## manifest.php

主题描述文件，返回数组：

```php
<?php
return [
    'name'        => '主题名称',
    'slug'        => 'your-theme',    // 必须与目录名一致
    'version'     => '1.0.0',
    'author'      => '作者名称',
    'homepage'    => 'https://example.com',
    'description' => '主题简介',
];
```

## 模板渲染机制

静态生成器将以下变量注入模板：

### 全局变量（所有模板可用）

| 变量          | 类型     | 说明                                             |
| ----------- | ------ | ---------------------------------------------- |
| `$site`     | array  | 站点设置（title, description, keywords, url, icp 等） |
| `$nav`      | array  | 导航菜单列表（id, name, url, target, children）        |
| `$links`    | array  | 友情链接列表（id, name, url, description）             |
| `$theme`    | string | 当前主题名称                                         |
| `$themeUrl` | string | 主题资源 URL 前缀（如 `/x-admin/themes/default`）       |

### index.php / category.php / tag.php 变量

| 变量            | 类型     | 说明                       |
| ------------- | ------ | ------------------------ |
| `$title`      | string | 页面标题                     |
| `$items`      | array  | 文章列表                     |
| `$page`       | int    | 当前页码                     |
| `$pages`      | int    | 总页数                      |
| `$type`       | string | 页面类型（index/category/tag） |
| `$currentCat` | array  | 当前分类信息（仅 category.php）   |
| `$currentTag` | array  | 当前标签信息（仅 tag.php）        |

### \$items 数组结构

每篇文章对象：

```php
[
    'id'            => 1,
    'title'         => '文章标题',
    'slug'          => 'article-slug',
    'excerpt'       => '文章摘要',
    'content_md'    => 'Markdown 原文',
    'content_html'  => '<p>HTML 内容</p>',
    'category_id'   => 1,
    'cat_name'      => '分类名称',
    'cat_slug'      => 'category-slug',
    'status'        => 'published',
    'cover'         => '/uploads/2026/08/cover.jpg',
    'sort'          => 0,
    'views'         => 123,
    'published_at'  => '2026-08-28 12:00:00',
    'created_at'    => '2026-08-28 12:00:00',
    'updated_at'    => '2026-08-28 12:00:00',
    'seo_title'     => 'SEO 标题',
    'seo_keywords'  => '关键词',
    'seo_description' => 'SEO 描述',
    'tags'          => [           // 标签列表
        ['id'=>1, 'name'=>'PHP', 'slug'=>'php'],
        ['id'=>2, 'name'=>'CMS', 'slug'=>'cms'],
    ],
]
```

### article.php 变量

| 变量      | 类型    | 说明                     | <br /> |
| ------- | ----- | ---------------------- | :----- |
| `$item` | array | 文章数据（结构同 \$items 元素）   | <br /> |
| `$prev` | array | 上一篇文章（id, title, slug） | <br /> |
| `$next` | array | 下一篇文章（id, title, slug） | <br /> |

### page.php 变量

| 变量      | 类型    | 说明                  |
| ------- | ----- | ------------------- |
| `$item` | array | 单页数据（结构同文章，但无标签和分类） |

## 模板函数

以下辅助函数在所有模板中可用：

### 链接生成

```php
// 文章链接
article_url($slug);        // → /article/slug.html

// 分类链接
category_url($slug);       // → /category/slug.html

// 标签链接
tag_url($slug);            // → /tag/slug.html

// 单页链接
page_url($slug);           // → /page/slug.html

// 分页链接
paginate_url($type, $slug, $page);  // → /index-2.html 或 /category/slug-2.html
```

### 内容处理

```php
// Markdown 转 HTML
md_to_html($markdown);

// 提取摘要
excerpt($html, $length = 200);

// 日期格式化
fmt_date($time, $format = 'Y-m-d');

// HTML 转义
e($string);
```

### 分页组件

```php
// 在模板中输出分页导航
pagination($page, $pages, $type, $slug);
```

## 模板编写示例

### header.php

```php
<?php /** @var array $site, $nav, $themeUrl */ ?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title ?? $site['title']) ?></title>
    <meta name="description" content="<?= e($site['description'] ?? '') ?>">
    <link rel="stylesheet" href="<?= $themeUrl ?>/style.css">
</head>
<body>
<header>
    <a href="/" class="logo"><?= e($site['title']) ?></a>
    <nav>
        <?php foreach ($nav as $item): ?>
            <a href="<?= e($item['url']) ?>" target="<?= e($item['target']) ?>">
                <?= e($item['name']) ?>
            </a>
        <?php endforeach; ?>
    </nav>
</header>
<main>
```

### footer.php

```php
</main>
<footer>
    <?php if (!empty($links)): ?>
    <div class="links">
        <?php foreach ($links as $link): ?>
            <a href="<?= e($link['url']) ?>" target="_blank"><?= e($link['name']) ?></a>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
    <p>&copy; <?= date('Y') ?> <?= e($site['title']) ?></p>
    <?php if (!empty($site['icp'])): ?>
        <a href="https://beian.miit.gov.cn/" target="_blank"><?= e($site['icp']) ?></a>
    <?php endif; ?>
</footer>
<script src="<?= $themeUrl ?>/script.js"></script>
</body>
</html>
```

### index.php

```php
<?php include __DIR__ . '/header.php'; ?>
<div class="post-list">
    <?php foreach ($items as $item): ?>
        <article class="post">
            <h2><a href="<?= article_url($item['slug']) ?>"><?= e($item['title']) ?></a></h2>
            <div class="meta">
                <time><?= fmt_date($item['published_at']) ?></time>
                <a href="<?= category_url($item['cat_slug']) ?>"><?= e($item['cat_name']) ?></a>
            </div>
            <p class="excerpt"><?= e($item['excerpt']) ?></p>
            <a href="<?= article_url($item['slug']) ?>">阅读全文 →</a>
        </article>
    <?php endforeach; ?>
</div>
<?php pagination($page, $pages, 'index'); ?>
<?php include __DIR__ . '/footer.php'; ?>
```

### article.php

```php
<?php include __DIR__ . '/header.php'; ?>
<article class="article">
    <h1><?= e($item['title']) ?></h1>
    <div class="meta">
        <time><?= fmt_date($item['published_at']) ?></time>
        <?php if (!empty($item['tags'])): ?>
            <?php foreach ($item['tags'] as $tag): ?>
                <a href="<?= tag_url($tag['slug']) ?>"><?= e($tag['name']) ?></a>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
    <div class="article-content">
        <?= $item['content_html'] ?>
    </div>
</article>
<nav class="neighbors">
    <?php if ($prev): ?>
        <a href="<?= article_url($prev['slug']) ?>">← <?= e($prev['title']) ?></a>
    <?php endif; ?>
    <?php if ($next): ?>
        <a href="<?= article_url($next['slug']) ?>"><?= e($next['title']) ?> →</a>
    <?php endif; ?>
</nav>
<?php include __DIR__ . '/footer.php'; ?>
```

## 创建新主题

1. 复制 `themes/default/` 目录为 `themes/your-theme/`
2. 修改 `manifest.php` 中的名称和 slug
3. 编辑模板文件和 `style.css`
4. 制作 `screenshot.png` 预览图（推荐 400x300）
5. 在后台 → 系统设置 → 主题中切换到新主题
6. 点击「全量生成」重新生成所有静态页

## 主题开发注意事项

### 路径处理

- 所有资源引用使用 `<?= $themeUrl ?>` 前缀
- 文章/分类/标签链接使用模板函数生成，不要硬编码
- 静态生成后路径为相对路径，确保不依赖域名

### 变量安全

- 输出用户内容时使用 `e()` 转义，防止 XSS
- `content_html` 已经过滤，可直接输出

### 响应式设计

- 推荐使用 CSS Grid/Flexbox 布局
- 移动端优先，确保在各种屏幕尺寸下可读

### 分页

- 使用 `pagination()` 函数生成分页导航
- 分页 URL 格式：`/index-2.html`、`/category/slug-2.html`

