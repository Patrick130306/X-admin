<?php
// 分类列表页。变量：$category, $items, $page, $pages
?>
<div class="archive-head">
  <h1 class="archive-title">分类：<?= e($category['name']) ?></h1>
  <?php if (!empty($category['description'])): ?><p class="archive-desc"><?= e($category['description']) ?></p><?php endif; ?>
</div>
<section class="post-list">
  <?php if (empty($items)): ?>
    <div class="empty">该分类下暂无内容。</div>
  <?php else: foreach ($items as $it): ?>
    <article class="post-card">
      <div class="post-body">
        <h2 class="post-title"><a href="<?= e($t->article($it['slug'])) ?>"><?= e($it['title']) ?></a></h2>
        <div class="post-meta">
          <span class="meta-date"><?= fmt_date($it['published_at'] ?: $it['created_at']) ?></span>
          <span class="meta-views"><?= (int)$it['views'] ?> 阅读</span>
        </div>
        <p class="post-excerpt"><?= e($it['excerpt'] ?: excerpt($it['content_html'])) ?></p>
        <a class="read-more" href="<?= e($t->article($it['slug'])) ?>">阅读全文 →</a>
      </div>
    </article>
  <?php endforeach; endif; ?>
</section>
<?= $t->pager('category', $category['slug'], $page, $pages) ?>
