<?php
// 列表回退模板（category/tag 缺省时使用）。变量：$items,$page,$pages,$type,$category/$tag
?>
<section class="post-list">
  <?php if (empty($items)): ?>
    <div class="empty">该分类/标签下暂无内容。</div>
  <?php else: foreach ($items as $it): ?>
    <article class="post-card">
      <div class="post-body">
        <h2 class="post-title"><a href="<?= e($t->article($it['slug'])) ?>"><?= e($it['title']) ?></a></h2>
        <div class="post-meta">
          <span class="meta-date"><?= fmt_date($it['published_at'] ?: $it['created_at']) ?></span>
          <?php if (!empty($it['cat_name'])): ?>
            <span class="meta-cat"><a href="<?= e($t->category($it['cat_slug'])) ?>"><?= e($it['cat_name']) ?></a></span>
          <?php endif; ?>
        </div>
        <p class="post-excerpt"><?= e($it['excerpt'] ?: excerpt($it['content_html'])) ?></p>
        <a class="read-more" href="<?= e($t->article($it['slug'])) ?>">阅读全文 →</a>
      </div>
    </article>
  <?php endforeach; endif; ?>
</section>
<?php
  $slug = ($type === 'category' ? ($category['slug'] ?? '') : ($tag['slug'] ?? ''));
  echo $t->pager($type, $slug, $page, $pages);
?>
