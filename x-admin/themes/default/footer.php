</div><!-- /.container -->
</main>
<footer class="site-footer">
  <div class="container footer-inner">
    <div class="footer-text">
      <?= $site['footer'] ? $site['footer'] : 'Powered by X-admin v' . e($site['version']) ?>
    </div>
    <?php if (!empty($site['links'])): ?>
    <div class="footer-links">
      <span>友情链接：</span>
      <?php foreach ($site['links'] as $l): ?>
        <a href="<?= e($l['url']) ?>" target="_blank" rel="noopener nofollow"><?= e($l['name']) ?></a>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
    <?php if (!empty($site['icp'])): ?>
      <div class="footer-icp"><a href="https://beian.miit.gov.cn/" target="_blank" rel="nofollow"><?= e($site['icp']) ?></a></div>
    <?php endif; ?>
  </div>
</footer>
<script>
document.querySelector('.nav-toggle')?.addEventListener('click',function(){
  document.querySelector('.main-nav').classList.toggle('open');
});
</script>
</body>
</html>
