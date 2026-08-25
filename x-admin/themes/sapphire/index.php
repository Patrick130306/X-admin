<?php
// Sapphire 首页。变量：$items, $page, $pages, $type='index'
?>
<section class="post-grid">
  <?php if (empty($items)): ?>
    <div class="empty">暂无内容。</div>
  <?php else: foreach ($items as $it): ?>
    <article class="post-card">
      <?php if (!empty($it['cover'])): ?>
        <a class="card-cover" href="<?= e($t->article($it['slug'])) ?>" style="background-image:url('<?= e($it['cover']) ?>')"></a>
      <?php endif; ?>
      <div class="card-body">
        <div class="post-meta">
          <?php if (!empty($it['cat_name'])): ?>
            <a class="cat-badge" href="<?= e($t->category($it['cat_slug'])) ?>"><?= e($it['cat_name']) ?></a>
          <?php endif; ?>
          <time><?= fmt_date($it['published_at'] ?: $it['created_at']) ?></time>
        </div>
        <h2 class="post-title"><a href="<?= e($t->article($it['slug'])) ?>"><?= e($it['title']) ?></a></h2>
        <p class="post-excerpt"><?= e($it['excerpt'] ?: excerpt($it['content_html'])) ?></p>
        <a class="read-more" href="<?= e($t->article($it['slug'])) ?>">了解详情 →</a>
      </div>
    </article>
  <?php endforeach; endif; ?>
</section>
<?= $t->pager('index', '', $page, $pages) ?>
