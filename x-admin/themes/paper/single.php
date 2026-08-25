<?php
// Paper 详情回退。变量：$item, $type
$c = $item ?? $content;
?>
<article class="article">
  <h1 class="article-title"><?= e($c['title']) ?></h1>
  <div class="article-content md-body"><?= $c['content_html'] ?></div>
</article>
