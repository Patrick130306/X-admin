<?php
// Sapphire 文章详情。变量：$item($content), $category, $tags, $author, $prev, $next
$c = $item ?? $content;
?>
<article class="article">
  <header class="article-head">
    <div class="article-meta">
      <?php if (!empty($category)): ?>
        <a class="cat-badge" href="<?= e($t->category($category['slug'])) ?>"><?= e($category['name']) ?></a>
      <?php endif; ?>
      <time><?= fmt_date($c['published_at'] ?: $c['created_at'], 'Y-m-d H:i') ?></time>
      <?php if (!empty($author)): ?><span class="author"><?= e($author['nickname'] ?: $author['username']) ?></span><?php endif; ?>
      <span class="views"><?= (int)$c['views'] ?> 阅读</span>
    </div>
    <h1 class="article-title"><?= e($c['title']) ?></h1>
  </header>
  <?php if (!empty($c['cover'])): ?>
    <div class="article-cover"><img src="<?= e($c['cover']) ?>" alt="<?= e($c['title']) ?>"></div>
  <?php endif; ?>
  <div class="article-content md-body">
    <?= $c['content_html'] ?>
  </div>
  <?php if (!empty($tags)): ?>
  <div class="article-tags">
    <?php foreach ($tags as $tg): ?>
      <a class="tag-chip" href="<?= e($t->tag($tg['slug'])) ?>"><?= e($tg['name']) ?></a>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
  <nav class="article-nav">
    <?php if (!empty($prev)): ?>
      <a class="nav-card nav-prev" href="<?= e($t->article($prev['slug'])) ?>">
        <span class="nav-label">上一篇文章</span>
        <span class="nav-title"><?= e($prev['title']) ?></span>
      </a>
    <?php else: ?><span class="nav-card empty"></span><?php endif; ?>
    <?php if (!empty($next)): ?>
      <a class="nav-card nav-next" href="<?= e($t->article($next['slug'])) ?>">
        <span class="nav-label">下一篇文章</span>
        <span class="nav-title"><?= e($next['title']) ?></span>
      </a>
    <?php else: ?><span class="nav-card empty"></span><?php endif; ?>
  </nav>
</article>
