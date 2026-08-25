<?php
// Paper 首页。变量：$items, $page, $pages, $type='index'
?>
<section class="post-list">
  <?php if (empty($items)): ?>
    <div class="empty">暂无内容。</div>
  <?php else: foreach ($items as $it): ?>
    <article class="post">
      <div class="post-meta">
        <time><?= fmt_date($it['published_at'] ?: $it['created_at']) ?></time>
        <?php if (!empty($it['cat_name'])): ?>
          <span class="sep">·</span>
          <a class="cat" href="<?= e($t->category($it['cat_slug'])) ?>"><?= e($it['cat_name']) ?></a>
        <?php endif; ?>
      </div>
      <h2 class="post-title"><a href="<?= e($t->article($it['slug'])) ?>"><?= e($it['title']) ?></a></h2>
      <p class="post-excerpt"><?= e($it['excerpt'] ?: excerpt($it['content_html'])) ?></p>
      <a class="read-more" href="<?= e($t->article($it['slug'])) ?>">阅读 →</a>
    </article>
  <?php endforeach; endif; ?>
</section>
<?= $t->pager('index', '', $page, $pages) ?>
