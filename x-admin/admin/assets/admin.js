/* X-admin 后台 JS */
(function(){
  var ta = document.getElementById('content_md');
  var bar = document.querySelector('.editor-bar');
  var csrf = window.XA_CSRF || '';

  /* ---- 工具函数 ---- */
  // 在光标处插入文本
  function insertAtCursor(text, selectLen) {
    var s = ta.selectionStart, e = ta.selectionEnd;
    ta.value = ta.value.substring(0, s) + text + ta.value.substring(e);
    var end = s + text.length;
    if (selectLen) { ta.setSelectionRange(s, s + selectLen); }
    else { ta.setSelectionRange(end, end); }
    ta.focus();
    ta.dispatchEvent(new Event('input'));
  }

  // 替换文本中的占位符
  function replacePlaceholder(placeholder, replacement) {
    var idx = ta.value.indexOf(placeholder);
    if (idx >= 0) {
      ta.value = ta.value.substring(0, idx) + replacement + ta.value.substring(idx + placeholder.length);
      ta.dispatchEvent(new Event('input'));
    } else {
      insertAtCursor(replacement);
    }
  }

  // 上传文件到服务器
  function uploadFile(file) {
    var formData = new FormData();
    formData.append('file', file);
    return fetch('api/upload.php', {
      method: 'POST',
      headers: { 'X-CSRF-Token': csrf },
      body: formData
    }).then(function(r) { return r.json(); });
  }

  // 处理单个文件上传，插入 Markdown
  function handleUpload(file) {
    var isImage = file.type && file.type.startsWith('image/');
    // 生成唯一占位符，防止多个同时上传时冲突
    var uid = 'upload_' + Date.now() + '_' + Math.floor(Math.random() * 10000);
    var placeholder = isImage ? '![' + uid + ']()' : '[' + uid + ']()';
    insertAtCursor('\n' + placeholder + '\n');

    return uploadFile(file).then(function(res) {
      if (res.error) {
        replacePlaceholder(placeholder, '<!-- 上传失败：' + res.error + ' -->');
        setTimeout(function() { replacePlaceholder('<!-- 上传失败：' + res.error + ' -->', ''); }, 3000);
        alert('上传失败：' + res.error);
        return;
      }
      var safeName = (file.name || 'file').replace(/[\[\]]/g, '');
      var md;
      if (isImage) {
        md = '![' + safeName + '](' + res.url + ')';
      } else {
        var sizeStr = res.size ? ' (' + formatSize(res.size) + ')' : '';
        md = '📎 [' + safeName + sizeStr + '](' + res.url + ')';
      }
      replacePlaceholder(placeholder, md.trim());
    }).catch(function(err) {
      replacePlaceholder(placeholder, '');
      alert('上传失败：' + err);
    });
  }

  // 格式化文件大小
  function formatSize(b) {
    if (b < 1024) return b + 'B';
    if (b < 1048576) return (b / 1024).toFixed(1) + 'KB';
    return (b / 1048576).toFixed(1) + 'MB';
  }

  /* ---- 编辑器工具栏 ---- */
  if (ta && bar) {
    bar.addEventListener('click', function(e) {
      var b = e.target.closest('button'); if (!b) return;
      e.preventDefault();
      var cmd = b.dataset.cmd, wrap = b.dataset.wrap;
      var s = ta.selectionStart, en = ta.selectionEnd, sel = ta.value.substring(s, en);
      var ins = '', newS = s, newE = en;
      if (wrap) {
        ins = wrap + sel + wrap; ta.value = ta.value.substring(0,s) + ins + ta.value.substring(en);
        newS = s + wrap.length; newE = en + wrap.length;
      } else if (cmd === 'link') {
        var url = prompt('链接地址', 'https://');
        if(!url) return; ins = '[' + (sel||'链接文本') + '](' + url + ')';
        ta.value = ta.value.substring(0,s) + ins + ta.value.substring(en); newS = s+ins.length; newE = newS;
      } else if (cmd === 'image') {
        // 图片：触发文件选择器
        imgInput.click();
        return;
      } else if (cmd === 'attach') {
        // 附件：触发文件选择器
        fileInput.click();
        return;
      } else if (cmd === 'heading') {
        ins = '## ' + sel; ta.value = ta.value.substring(0,s) + ins + ta.value.substring(en); newS = s+ins.length; newE = newS;
      } else if (cmd === 'list') {
        ins = '- ' + sel; ta.value = ta.value.substring(0,s) + ins + ta.value.substring(en); newS = s+ins.length; newE = newS;
      } else if (cmd === 'code') {
        ins = '`' + sel + '`'; ta.value = ta.value.substring(0,s) + ins + ta.value.substring(en); newS = s+ins.length; newE = newS;
      } else if (cmd === 'codeblock') {
        ins = '```\n' + sel + '\n```'; ta.value = ta.value.substring(0,s) + ins + ta.value.substring(en); newS = s+3; newE = newS;
      }
      ta.focus(); ta.setSelectionRange(newS, newE);
      ta.dispatchEvent(new Event('input'));
    });

    /* ---- 隐藏文件选择器 ---- */
    var imgInput = document.createElement('input');
    imgInput.type = 'file';
    imgInput.accept = 'image/*';
    imgInput.multiple = true;
    imgInput.style.display = 'none';
    document.body.appendChild(imgInput);

    var fileInput = document.createElement('input');
    fileInput.type = 'file';
    fileInput.multiple = true;
    fileInput.style.display = 'none';
    document.body.appendChild(fileInput);

    imgInput.addEventListener('change', function() {
      if (!this.files || !this.files.length) return;
      for (var i = 0; i < this.files.length; i++) {
        handleUpload(this.files[i]);
      }
      this.value = '';
    });

    fileInput.addEventListener('change', function() {
      if (!this.files || !this.files.length) return;
      for (var i = 0; i < this.files.length; i++) {
        handleUpload(this.files[i]);
      }
      this.value = '';
    });

    /* ---- 拖拽上传 ---- */
    ta.addEventListener('dragover', function(e) {
      e.preventDefault();
      ta.style.borderColor = '#3b82f6';
      ta.style.backgroundColor = '#f0f7ff';
    });
    ta.addEventListener('dragleave', function(e) {
      e.preventDefault();
      ta.style.borderColor = '';
      ta.style.backgroundColor = '';
    });
    ta.addEventListener('drop', function(e) {
      e.preventDefault();
      ta.style.borderColor = '';
      ta.style.backgroundColor = '';
      var files = e.dataTransfer.files;
      if (!files || !files.length) return;
      for (var i = 0; i < files.length; i++) {
        handleUpload(files[i]);
      }
    });

    /* ---- 粘贴图片 ---- */
    ta.addEventListener('paste', function(e) {
      var items = e.clipboardData ? e.clipboardData.items : [];
      for (var i = 0; i < items.length; i++) {
        if (items[i].type && items[i].type.indexOf('image') === 0) {
          var file = items[i].getAsFile();
          if (!file) continue;
          e.preventDefault();
          handleUpload(file);
          return;
        }
      }
    });
  }

  /* ---- 删除确认 ---- */
  document.querySelectorAll('[data-confirm]').forEach(function(el){
    el.addEventListener('click', function(e){
      if(!confirm(el.dataset.confirm)){ e.preventDefault(); }
    });
  });

  /* ---- 表单删除确认 ---- */
  document.querySelectorAll('form[data-delete]').forEach(function(f){
    f.addEventListener('submit', function(e){
      if(!confirm(f.dataset.delete)){ e.preventDefault(); }
    });
  });

  /* ---- CSRF Token 心跳续期（每 30 分钟刷新，防止页面停留过久过期）---- */
  (function(){
    if (!csrf) return;
    var CSRF_REFRESH_MS = 30 * 60 * 1000; // 30 分钟
    var WARN_MS            = 55 * 60 * 1000; // 55 分钟提醒（CSRF 有效期 1h）
    var pingedAt = Date.now();
    var warned = false;

    function applyNewToken(t) {
      if (!t) return;
      csrf = window.XA_CSRF = t;
      document.querySelectorAll('input[name="_csrf"]').forEach(function(i){ i.value = t; });
    }

    function refreshToken() {
      try {
        fetch('api/csrf.php', {
          method: 'GET',
          credentials: 'same-origin',
          headers: { 'Accept': 'application/json' }
        }).then(function(r){ return r.json(); })
          .then(function(res){ if (res && res.token) applyNewToken(res.token); pingedAt = Date.now(); warned = false; });
      } catch (e) {}
    }

    setInterval(function(){
      if ((Date.now() - pingedAt) >= CSRF_REFRESH_MS) refreshToken();
      if (!warned && (Date.now() - pingedAt) >= WARN_MS) {
        warned = true;
        if (confirm('页面停留时间较长，表单可能即将过期。是否刷新验证继续编辑？\n（点击"确定"即可刷新验证，已填写内容不会丢失）')) {
          refreshToken();
        }
      }
    }, 60 * 1000); // 每分钟检查一次

    if ((Date.now() - pingedAt) >= CSRF_REFRESH_MS) refreshToken();
  })();

  /* ---- 表单草稿自动保存（防止 419 跳转丢失已填写内容）---- */
  (function(){
    var form = document.getElementById('article-form');
    if (!form) return;
    var title = document.getElementById('title');
    var md    = document.getElementById('content_md');
    // 草稿 key：按页面 id 区分不同文章编辑页
    var pageId = (form.querySelector('input[name="type"]').value || 'article') + '-' +
                 (new URLSearchParams(location.search).get('id') || 'new');
    var KEY = 'xa_draft_' + pageId;

    // 加载草稿
    try {
      var d = JSON.parse(localStorage.getItem(KEY) || 'null');
      if (d) {
        var need = [];
        if (title && d.title && d.title !== title.value) need.push('标题');
        if (md && d.content_md && d.content_md !== md.value) need.push('正文');
        if (need.length && confirm('检测到未保存的草稿（' + need.join('、') + '），是否恢复？')) {
          if (title && d.title) title.value = d.title;
          if (md && d.content_md) md.value = d.content_md;
          if (md && d.content_md) md.dispatchEvent(new Event('input'));
        }
      }
    } catch (e) {}

    // 自动保存
    var tm = null;
    function save() {
      if (!title && !md) return;
      try {
        localStorage.setItem(KEY, JSON.stringify({
          t: Date.now(),
          title: title ? title.value : '',
          content_md: md ? md.value : ''
        }));
      } catch (e) {}
    }
    if (title) title.addEventListener('input', function(){ clearTimeout(tm); tm = setTimeout(save, 1500); });
    if (md)    md.addEventListener('input',    function(){ clearTimeout(tm); tm = setTimeout(save, 1500); });
    window.addEventListener('beforeunload', save);

    // 成功提交时清除草稿
    form.addEventListener('submit', function(){ try { localStorage.removeItem(KEY); } catch(e){} });
  })();
})();
