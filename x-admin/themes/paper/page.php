<?php
// Paper 单页。变量：$item($content)
$c = $item ?? $content;
?>
<article class="article page">
  <h1 class="article-title"><?= e($c['title']) ?></h1>
  <?php if (!empty($c['updated_at'])): ?>
  <div class="article-meta-top"><time>更新于 <?= fmt_date($c['updated_at']) ?></time></div>
  <?php endif; ?>
  <div class="article-content md-body">
    <?= $c['content_html'] ?>
  </div>
</article>
