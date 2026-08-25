<?php
// Sapphire 详情回退。变量：$item, $type
$c = $item ?? $content;
?>
<article class="article">
  <header class="article-head"><h1 class="article-title"><?= e($c['title']) ?></h1></header>
  <div class="article-content md-body"><?= $c['content_html'] ?></div>
</article>
