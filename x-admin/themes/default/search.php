<?php
// 搜索页。变量：$site, $nav, $assets, $t, $theme
// 静态页面，前端 JS 加载 search-index.json 做检索
?>
<section class="search-page">
  <form class="search-form" id="searchForm" onsubmit="return false">
    <input type="text" id="searchInput" placeholder="输入关键词搜索文章…" autocomplete="off" autofocus>
    <button type="submit" class="btn btn-primary">搜索</button>
  </form>
  <div class="search-stats" id="searchStats"></div>
  <div class="search-results" id="searchResults">
    <div class="search-hint">输入关键词，回车开始搜索。支持标题、分类、标签、正文匹配。</div>
  </div>
</section>
<style>
.search-page{max-width:760px;margin:0 auto;padding:8px 0 40px}
.search-form{display:flex;gap:8px;margin-bottom:16px}
.search-form input{flex:1;padding:10px 14px;border:1px solid var(--border,#e5e7eb);border-radius:8px;font-size:15px}
.search-stats{color:#6b7280;font-size:13px;margin-bottom:12px;min-height:18px}
.search-hint{color:#9ca3af;padding:40px 0;text-align:center}
.result-item{padding:16px 0;border-bottom:1px solid var(--border,#eee)}
.result-item:last-child{border-bottom:none}
.result-title{font-size:16px;font-weight:600;margin:0 0 6px}
.result-title a{color:var(--link,#2563eb);text-decoration:none}
.result-title a:hover{text-decoration:underline}
.result-meta{font-size:12px;color:#9ca3af;margin-bottom:6px}
.result-meta .chip{display:inline-block;padding:1px 7px;border-radius:10px;background:#f3f4f6;margin-right:6px;color:#6b7280}
.result-excerpt{font-size:14px;color:#4b5563;line-height:1.6}
.result-excerpt mark{background:#fef08a;color:inherit;padding:0 2px;border-radius:2px}
.no-result{padding:40px 0;text-align:center;color:#9ca3af}
.loading{padding:20px;text-align:center;color:#9ca3af}
</style>
<script>
(function(){
  var input = document.getElementById('searchInput');
  var results = document.getElementById('searchResults');
  var stats = document.getElementById('searchStats');
  var INDEX = null;          // 搜索索引缓存
  var BASE = '<?= e($site['url']) ?>';   // 相对站点根
  // 从 URL 读取初始关键词 ?q=
  var initQ = new URLSearchParams(location.search).get('q') || '';
  if (initQ) input.value = initQ;

  // 加载索引（相对根的 search-index.json）
  function loadIndex(cb){
    if (INDEX) { cb(); return; }
    results.innerHTML = '<div class="loading">加载索引中…</div>';
    fetch(BASE + '/search-index.json', {cache: 'no-cache'})
      .then(function(r){ if(!r.ok) throw new Error('索引加载失败'); return r.json(); })
      .then(function(d){ INDEX = d; cb(); })
      .catch(function(e){ results.innerHTML = '<div class="no-result">搜索索引加载失败：' + e.message + '</div>'; });
  }

  // 高亮关键词
  function highlight(text, kw){
    if (!kw || !text) return text || '';
    var safe = String(text);
    kw.forEach(function(k){
      if (!k) return;
      try { safe = safe.split(k).join('<mark>'+k+'</mark>'); } catch(e){}
    });
    return safe;
  }

  // 执行搜索
  function doSearch(){
    var q = (input.value || '').trim();
    if (!q) {
      results.innerHTML = '<div class="search-hint">输入关键词，回车开始搜索。支持标题、分类、标签、正文匹配。</div>';
      stats.textContent = '';
      return;
    }
    // 拆分多关键词（空格 AND 匹配）
    var kws = q.toLowerCase().split(/\s+/).filter(Boolean);
    var matched = [];
    for (var i=0; i<INDEX.length; i++){
      var it = INDEX[i];
      var hay = ((it.title||'')+' '+(it.category||'')+' '+(it.tags||[]).join(' ')+' '+(it.text||'')).toLowerCase();
      var ok = true;
      for (var j=0; j<kws.length; j++){ if (hay.indexOf(kws[j]) < 0){ ok=false; break; } }
      if (ok) matched.push(it);
    }
    // 渲染结果
    stats.textContent = '找到 ' + matched.length + ' 条结果（关键词：' + q + '）';
    if (!matched.length){
      results.innerHTML = '<div class="no-result">未找到相关内容，试试其他关键词？</div>';
      return;
    }
    var html = '';
    matched.forEach(function(it){
      var url = BASE + '/' + it.url;
      var meta = '';
      if (it.date) meta += '<span class="chip">'+it.date.substring(0,10)+'</span>';
      if (it.category) meta += '<span class="chip">'+escapeHtml(it.category)+'</span>';
      if (it.tags && it.tags.length) meta += '<span class="chip">#'+it.tags.map(escapeHtml).join(' #')+'</span>';
      var ex = it.excerpt || '';
      html += '<div class="result-item">'
        + '<h3 class="result-title"><a href="'+url+'">'+highlight(escapeHtml(it.title||'无标题'), kws)+'</a></h3>'
        + '<div class="result-meta">'+meta+'</div>'
        + '<p class="result-excerpt">'+highlight(escapeHtml(ex), kws)+'</p>'
        + '</div>';
    });
    results.innerHTML = html;
  }
  function escapeHtml(s){ return String(s==null?'':s).replace(/[&<>"']/g, function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];}); }

  // 回车触发
  input.addEventListener('keydown', function(e){
    if (e.key === 'Enter' || e.keyCode === 13){ e.preventDefault(); loadIndex(doSearch); }
  });
  document.getElementById('searchForm').addEventListener('submit', function(e){ e.preventDefault(); loadIndex(doSearch); });

  // 若带初始关键词，自动搜索
  if (initQ) loadIndex(doSearch);
})();
</script>
