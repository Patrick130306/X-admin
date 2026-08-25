<?php
// 文章详情页。变量：$item($content), $category, $tags, $author, $prev, $next
$c = $item ?? $content;
?>
<article class="article">
  <header class="article-head">
    <h1 class="article-title"><?= e($c['title']) ?></h1>
    <div class="article-meta">
      <span class="meta-date"><?= fmt_date($c['published_at'] ?: $c['created_at'], 'Y-m-d H:i') ?></span>
      <?php if (!empty($author)): ?><span class="meta-author"><?= e($author['nickname'] ?: $author['username']) ?></span><?php endif; ?>
      <?php if (!empty($category)): ?><span class="meta-cat"><a href="<?= e($t->category($category['slug'])) ?>"><?= e($category['name']) ?></a></span><?php endif; ?>
      <span class="meta-views"><?= (int)$c['views'] ?> 阅读</span>
    </div>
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
      <a class="tag-chip" href="<?= e($t->tag($tg['slug'])) ?>">#<?= e($tg['name']) ?></a>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
  <nav class="article-nav">
    <?php if (!empty($prev)): ?>
      <a class="nav-prev" href="<?= e($t->article($prev['slug'])) ?>"><span>上一篇</span><?= e($prev['title']) ?></a>
    <?php else: ?><span class="nav-prev empty"></span><?php endif; ?>
    <?php if (!empty($next)): ?>
      <a class="nav-next" href="<?= e($t->article($next['slug'])) ?>"><span>下一篇</span><?= e($next['title']) ?></a>
    <?php else: ?><span class="nav-next empty"></span><?php endif; ?>
  </nav>
</article>
