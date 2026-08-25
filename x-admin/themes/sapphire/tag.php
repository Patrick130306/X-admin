<?php
// Sapphire 标签列表页。变量：$tag, $items, $page, $pages
?>
<div class="archive-head">
  <div class="archive-eyebrow">标签</div>
  <h1 class="archive-title">#<?= e($tag['name']) ?></h1>
</div>
<section class="post-grid">
  <?php if (empty($items)): ?>
    <div class="empty">该标签下暂无内容。</div>
  <?php else: foreach ($items as $it): ?>
    <article class="post-card">
      <div class="card-body">
        <div class="post-meta"><time><?= fmt_date($it['published_at'] ?: $it['created_at']) ?></time></div>
        <h2 class="post-title"><a href="<?= e($t->article($it['slug'])) ?>"><?= e($it['title']) ?></a></h2>
        <p class="post-excerpt"><?= e($it['excerpt'] ?: excerpt($it['content_html'])) ?></p>
        <a class="read-more" href="<?= e($t->article($it['slug'])) ?>">了解详情 →</a>
      </div>
    </article>
  <?php endforeach; endif; ?>
</section>
<?= $t->pager('tag', $tag['slug'], $page, $pages) ?>
