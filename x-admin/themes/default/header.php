<?php if(!defined('XA_IN_THEME')) define('XA_IN_THEME', true);
// 主题顶部，可用 $site, $nav, $title, $assets, $t
$cur = $title ?? $site['title'];
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($cur) ?> - <?= e($site['title']) ?></title>
<meta name="description" content="<?= e($site['description']) ?>">
<meta name="keywords" content="<?= e($site['keywords']) ?>">
<link rel="alternate" type="application/rss+xml" title="<?= e($site['title']) ?>" href="<?= e($site['url']) ?>/rss.xml">
<link rel="stylesheet" href="<?= e($assets) ?>/style.css">
<?php if (function_exists('xa_theme_head')) xa_theme_head(); ?>
</head>
<body>
<header class="site-header">
  <div class="container header-inner">
    <a class="brand" href="<?= e($site['url']) ?>/">
      <span class="brand-mark">X</span>
      <span class="brand-name"><?= e($site['title']) ?></span>
    </a>
    <button class="nav-toggle" aria-label="菜单">☰</button>
    <nav class="main-nav">
      <?php foreach ($nav as $navItem): ?>
        <a href="<?= e($navItem['url']) ?>"<?= ($navItem['target'] ?? '_self') === '_blank' ? ' target="_blank" rel="noopener"' : '' ?>><?= e($navItem['name']) ?></a>
      <?php endforeach; ?>
      <a class="nav-search" href="<?= e($site['url']) ?>/search.html" aria-label="搜索">🔍</a>
    </nav>
  </div>
</header>
<main class="site-main">
<div class="container">
