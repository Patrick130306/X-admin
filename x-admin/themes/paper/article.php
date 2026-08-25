<?php
// Paper 文章详情。变量：$item($content), $category, $tags, $author, $prev, $next
$c = $item ?? $content;
?>
<article class="article">
  <div class="article-meta-top">
    <time><?= fmt_date($c['published_at'] ?: $c['created_at'], 'Y-m-d H:i') ?></time>
    <?php if (!empty($category)): ?>
      <span class="sep">·</span>
      <a class="cat" href="<?= e($t->category($category['slug'])) ?>"><?= e($category['name']) ?></a>
    <?php endif; ?>
    <?php if (!empty($author)): ?>
      <span class="sep">·</span>
      <span class="author"><?= e($author['nickname'] ?: $author['username']) ?></span>
    <?php endif; ?>
  </div>
  <h1 class="article-title"><?= e($c['title']) ?></h1>
  <?php if (!empty($c['cover'])): ?>
    <div class="article-cover"><img src="<?= e($c['cover']) ?>" alt="<?= e($c['title']) ?>"></div>
  <?php endif; ?>
  <div class="article-content md-body">
    <?= $c['content_html'] ?>
  </div>
  <?php if (!empty($tags)): ?>
  <div class="article-tags">
    <?php foreach ($tags as $tg): ?>
      <a class="tag" href="<?= e($t->tag($tg['slug'])) ?>">#<?= e($tg['name']) ?></a>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
  <nav class="article-nav">
    <?php if (!empty($prev)): ?>
      <a class="nav-prev" href="<?= e($t->article($prev['slug'])) ?>">← <?= e($prev['title']) ?></a>
    <?php else: ?><span class="nav-prev empty"></span><?php endif; ?>
    <?php if (!empty($next)): ?>
      <a class="nav-next" href="<?= e($t->article($next['slug'])) ?>"><?= e($next['title']) ?> →</a>
    <?php else: ?><span class="nav-next empty"></span><?php endif; ?>
  </nav>
</article>
