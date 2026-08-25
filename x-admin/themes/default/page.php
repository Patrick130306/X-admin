<?php
// 单页详情页。变量：$item($content)
$c = $item ?? $content;
?>
<article class="article page">
  <header class="article-head">
    <h1 class="article-title"><?= e($c['title']) ?></h1>
    <?php if (!empty($c['updated_at'])): ?>
    <div class="article-meta"><span class="meta-date">更新于 <?= fmt_date($c['updated_at']) ?></span></div>
    <?php endif; ?>
  </header>
  <div class="article-content md-body">
    <?= $c['content_html'] ?>
  </div>
</article>
