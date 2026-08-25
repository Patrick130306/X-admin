<?php
/**
 * 示例插件 - 演示 X-admin 钩子系统
 * 启用后将：1) 在静态页底部注入自定义统计代码；2) 为文章页内容顶部添加阅读时间提示。
 */

// 1) 在主题底部输出统计代码（可自行修改为百度统计/Google Analytics 等）
xa_hook('theme.footer', function (&$p) {
    echo "\n<!-- X-admin 示例插件：统计代码 -->\n";
    echo "<script>console.log('X-admin example plugin loaded');</script>\n";
}, 10);

// 2) 对文章页 HTML 做过滤，在正文前插入阅读时间
xa_hook('static.html', function ($html, $tpl, $vars) {
    if ($tpl !== 'article.php' || empty($vars['item']['content_html'])) return $html;
    $text = strip_tags($vars['item']['content_html']);
    $text = preg_replace('/\s+/', '', $text);
    $len  = mb_strlen($text, 'UTF-8');
    $mins = max(1, (int)ceil($len / 400)); // 中文约 400 字/分钟
    $badge = '<div class="read-time" style="margin-bottom:16px;padding:8px 14px;background:#eef2ff;color:#4f46e5;border-radius:8px;display:inline-block;font-size:13px">📖 预计阅读 '.$mins.' 分钟</div>';
    // 插入到 article-content 前
    return preg_replace('/(<div class="article-content[^"]*")/', $badge . '$1', $html, 1);
}, 10);

// 3) 后台侧边栏可扩展（演示用）
xa_hook('admin.sidebar', function (&$p) {
    // 可在此输出后台侧边栏扩展项
}, 10);
