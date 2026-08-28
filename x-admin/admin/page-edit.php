<?php
/** 单页编辑 */
require_once __DIR__ . '/_init.php';
admin_head('编辑单页');
show_flash();

$id = (int)gp('id', 0);
$article = ['id'=>0,'type'=>'page','title'=>'','slug'=>'','excerpt'=>'','content_md'=>'','content_html'=>'',
    'status'=>'draft','sort'=>0,'seo_title'=>'','seo_keywords'=>'','seo_description'=>'','published_at'=>date('Y-m-d H:i:s')];
if ($id) {
    $a = db()->one('SELECT * FROM contents WHERE id=:id AND type=\'page\'', [':id'=>$id]);
    if (!$a) { flash('err','单页不存在'); redirect('pages.php'); }
    $article = array_merge($article, $a);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim(post('title',''));
    $md = post('content_md','');
    $slugIn = trim(post('slug',''));
    $status = post('status','draft')==='published'?'published':'draft';
    $sort = (int)post('sort',0);
    $pubAt = trim(post('published_at','')) ?: date('Y-m-d H:i:s');
    $seoT = trim(post('seo_title','')); $seoK=trim(post('seo_keywords','')); $seoD=trim(post('seo_description',''));
    if ($title==='') { flash('err','请填写标题'); redirect('page-edit.php'.($id?'?id='.$id:'')); }
    $base = make_slug($slugIn !== '' ? $slugIn : $title, 'page');
    // 插件可拦截 slug 生成（如调用翻译 API 将中文标题翻译为英文 slug）
    $base = hook()->filter('slug.make', $base, ['title'=>$title, 'type'=>'page', 'id'=>$id, 'input'=>$slugIn]);
    $slug = $base; $i = 2;
    while ((int)db()->val("SELECT id FROM contents WHERE slug=:s AND id<>:id", [':s'=>$slug,':id'=>$id])) {
        $slug = $base . '-' . ($i++);
    }
    $html = md_to_html($md);
    $data = ['type'=>'page','title'=>$title,'slug'=>$slug,'excerpt'=>excerpt($html),'content_md'=>$md,'content_html'=>$html,
        'status'=>$status,'sort'=>$sort,'seo_title'=>$seoT,'seo_keywords'=>$seoK,'seo_description'=>$seoD,
        'published_at'=>$pubAt,'updated_at'=>date('Y-m-d H:i:s')];
    hook()->fire('content.save',['data'=>&$data,'id'=>$id,'type'=>'page']);
    // 记录旧 slug
    $oldSlug = null;
    if ($id) {
        $old = db()->val('SELECT slug FROM contents WHERE id=:id', [':id'=>$id]);
        if ($old && $old !== $slug) $oldSlug = $old;
        db()->update('contents',$data,'id=:id',[':id'=>$id]); flash('ok','单页已更新');
    }
    else { $data['author_id']=(int)$CURRENT_USER['id']; $data['created_at']=date('Y-m-d H:i:s'); $data['views']=0; $id=(int)db()->insert('contents',$data); flash('ok','单页已创建'); }
    // 智能增量生成（已发布生成详情页，草稿清理旧文件；同步重建索引/RSS/Sitemap）
    try { (new StaticGenerator())->generateContent($id, $oldSlug); } catch(Throwable $e){flash('err','静态生成失败：'.$e->getMessage());}
    redirect('page-edit.php?id='.$id);
}
?>
<div class="card">
<form method="post">
  <?= Auth::csrfField() ?>
  <div style="display:grid;grid-template-columns:1fr 300px;gap:20px;align-items:start">
    <div>
      <div class="form-row"><label>标题 <span class="req">*</span></label><input type="text" name="title" value="<?= e($article['title']) ?>" required></div>
      <div class="form-row">
        <label>正文（Markdown）</label>
        <div class="editor-bar">
          <button type="button" data-cmd="heading">H</button>
          <button type="button" data-wrap="**">B</button>
          <button type="button" data-wrap="*"><em>I</em></button>
          <button type="button" data-cmd="code">Code</button>
          <button type="button" data-cmd="codeblock">{ }</button>
          <button type="button" data-cmd="link">链接</button>
          <button type="button" data-cmd="image">🖼 图片</button>
          <button type="button" data-cmd="attach">📎 附件</button>
        </div>
        <textarea name="content_md" id="content_md" placeholder="输入单页内容…"><?= e($article['content_md']) ?></textarea>
      </div>
    </div>
    <aside>
      <div class="form-row"><label>发布</label>
        <div style="display:flex;gap:8px"><select name="status" style="flex:1"><option value="draft" <?= $article['status']==='draft'?'selected':'' ?>>草稿</option><option value="published" <?= $article['status']==='published'?'selected':'' ?>>已发布</option></select><button class="btn btn-primary" type="submit">保存</button></div>
      </div>
      <div class="form-row"><label>别名</label><input type="text" name="slug" value="<?= e($article['slug']) ?>" placeholder="auto"></div>
      <div class="form-row"><label>排序</label><input type="number" name="sort" value="<?= (int)$article['sort'] ?>"></div>
      <div class="form-row"><label>发布时间</label><input type="text" name="published_at" value="<?= e($article['published_at']) ?>"></div>
      <details><summary style="cursor:pointer;padding:8px 0;font-weight:600">SEO 优化</summary>
        <div class="form-row" style="margin-top:12px"><label>SEO 标题</label><input type="text" name="seo_title" value="<?= e($article['seo_title']) ?>"></div>
        <div class="form-row"><label>关键词</label><input type="text" name="seo_keywords" value="<?= e($article['seo_keywords']) ?>"></div>
        <div class="form-row"><label>描述</label><textarea name="seo_description" style="min-height:60px"><?= e($article['seo_description']) ?></textarea></div>
      </details>
    </aside>
  </div>
</form>
</div>
<script>window.XA_CSRF = <?= json_encode(Auth::csrfToken()) ?>;</script>
<?php admin_foot();
