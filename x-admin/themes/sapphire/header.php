<?php if(!defined('XA_IN_THEME')) define('XA_IN_THEME', true);
// Sapphire 主题顶部。可用 $site, $nav, $title, $assets, $t
$cur = $title ?? $site['title'];
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($cur) ?> · <?= e($site['title']) ?></title>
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
      <span class="brand-mark"></span>
      <span class="brand-name"><?= e($site['title']) ?></span>
    </a>
    <button class="nav-toggle" aria-label="菜单"><span></span><span></span><span></span></button>
    <nav class="main-nav">
      <?php foreach ($nav as $navItem): ?>
        <a href="<?= e($navItem['url']) ?>"<?= ($navItem['target'] ?? '_self') === '_blank' ? ' target="_blank" rel="noopener"' : '' ?>><?= e($navItem['name']) ?></a>
      <?php endforeach; ?>
      <a class="nav-search" href="<?= e($site['url']) ?>/search.html" aria-label="搜索">
        <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><circle cx="7" cy="7" r="5" stroke="currentColor" stroke-width="1.5"/><path d="M11 11l3 3" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
      </a>
    </nav>
  </div>
</header>
<main class="site-main">
<div class="container">
