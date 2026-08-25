<?php
// Sapphire 搜索页。变量：$site, $nav, $assets, $t
?>
<section class="search-page">
  <div class="search-hero">
    <h1>搜索内容</h1>
    <form class="search-form" id="searchForm" onsubmit="return false">
      <svg class="search-icon" width="18" height="18" viewBox="0 0 16 16" fill="none"><circle cx="7" cy="7" r="5" stroke="currentColor" stroke-width="1.5"/><path d="M11 11l3 3" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
      <input type="text" id="searchInput" placeholder="输入关键词搜索…" autocomplete="off" autofocus>
      <button type="submit">搜索</button>
    </form>
  </div>
  <div class="search-stats" id="searchStats"></div>
  <div class="search-results" id="searchResults">
    <div class="search-hint">输入关键词，回车开始搜索。支持标题、分类、标签、正文匹配。</div>
  </div>
</section>
<script>
(function(){
  var input=document.getElementById('searchInput'),results=document.getElementById('searchResults'),stats=document.getElementById('searchStats'),INDEX=null;
  var BASE='<?= e($site['url']) ?>';
  var initQ=new URLSearchParams(location.search).get('q')||'';
  if(initQ)input.value=initQ;
  function loadIndex(cb){if(INDEX){cb();return;}results.innerHTML='<div class="search-hint">加载索引中…</div>';fetch(BASE+'/search-index.json',{cache:'no-cache'}).then(function(r){if(!r.ok)throw new Error('索引加载失败');return r.json();}).then(function(d){INDEX=d;cb();}).catch(function(e){results.innerHTML='<div class="search-hint">索引加载失败：'+e.message+'</div>';});}
  function hl(t,k){if(!k||!t)return t||'';var s=String(t);k.forEach(function(x){if(x)try{s=s.split(x).join('<mark>'+x+'</mark>');}catch(e){}});return s;}
  function esc(s){return String(s==null?'':s).replace(/[&<>"']/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];});}
  function search(){var q=(input.value||'').trim();if(!q){results.innerHTML='<div class="search-hint">输入关键词，回车开始搜索。支持标题、分类、标签、正文匹配。</div>';stats.textContent='';return;}var kws=q.toLowerCase().split(/\s+/).filter(Boolean),m=[];for(var i=0;i<INDEX.length;i++){var it=INDEX[i],hay=((it.title||'')+' '+(it.category||'')+' '+(it.tags||[]).join(' ')+' '+(it.text||'')).toLowerCase(),ok=true;for(var j=0;j<kws.length;j++){if(hay.indexOf(kws[j])<0){ok=false;break;}}if(ok)m.push(it);}stats.textContent='找到 '+m.length+' 条结果';if(!m.length){results.innerHTML='<div class="search-hint">未找到相关内容，试试其他关键词？</div>';return;}var h='';m.forEach(function(it){var url=BASE+'/'+it.url,meta='';if(it.date)meta+='<time>'+it.date.substring(0,10)+'</time>';if(it.category)meta+='<span class="cat-badge">'+esc(it.category)+'</span>';h+='<article class="post-card"><div class="card-body"><div class="post-meta">'+meta+'</div><h2 class="post-title"><a href="'+url+'">'+hl(esc(it.title||'无标题'),kws)+'</a></h2><p class="post-excerpt">'+hl(esc(it.excerpt||''),kws)+'</p></div></article>';});results.innerHTML=h;}
  input.addEventListener('keydown',function(e){if(e.key==='Enter'||e.keyCode===13){e.preventDefault();loadIndex(search);}});
  document.getElementById('searchForm').addEventListener('submit',function(e){e.preventDefault();loadIndex(search);});
  if(initQ)loadIndex(search);
})();
</script>
