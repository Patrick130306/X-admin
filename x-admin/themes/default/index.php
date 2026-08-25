<?php
// 首页模板。变量：$items, $page, $pages, $type='index'
?>
<section class="post-list">
  <?php if (empty($items)): ?>
    <div class="empty">暂无内容，请到后台添加文章并生成静态页面。</div>
  <?php else: foreach ($items as $it): ?>
    <article class="post-card">
      <?php if (!empty($it['cover'])): ?>
        <a class="post-cover" href="<?= e($t->article($it['slug'])) ?>" style="background-image:url('<?= e($it['cover']) ?>')"></a>
      <?php endif; ?>
      <div class="post-body">
        <h2 class="post-title"><a href="<?= e($t->article($it['slug'])) ?>"><?= e($it['title']) ?></a></h2>
        <div class="post-meta">
          <span class="meta-date"><?= fmt_date($it['published_at'] ?: $it['created_at']) ?></span>
          <?php if (!empty($it['cat_name'])): ?>
            <span class="meta-cat"><a href="<?= e($t->category($it['cat_slug'])) ?>"><?= e($it['cat_name']) ?></a></span>
          <?php endif; ?>
          <span class="meta-views"><?= (int)$it['views'] ?> 阅读</span>
        </div>
        <p class="post-excerpt"><?= e($it['excerpt'] ?: excerpt($it['content_html'])) ?></p>
        <a class="read-more" href="<?= e($t->article($it['slug'])) ?>">阅读全文 →</a>
      </div>
    </article>
  <?php endforeach; endif; ?>
</section>
<?= $t->pager('index', '', $page, $pages) ?>
