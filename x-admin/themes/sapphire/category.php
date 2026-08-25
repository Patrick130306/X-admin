<?php
// Sapphire 分类列表页。变量：$category, $items, $page, $pages
?>
<div class="archive-head">
  <div class="archive-eyebrow">分类</div>
  <h1 class="archive-title"><?= e($category['name']) ?></h1>
  <?php if (!empty($category['description'])): ?><p class="archive-desc"><?= e($category['description']) ?></p><?php endif; ?>
</div>
<section class="post-grid">
  <?php if (empty($items)): ?>
    <div class="empty">该分类下暂无内容。</div>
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
<?= $t->pager('category', $category['slug'], $page, $pages) ?>
