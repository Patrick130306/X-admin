# 07 - 插件系统

## 7.1 插件目录约定

每个插件 = `plugins/` 下一个子目录。目录名 = 插件 slug（系统内部唯一标识）。

**必含文件**（缺少会导致插件无法被后台识别或加载失败）：

| 文件 | 作用 | 缺失行为 |
|------|------|----------|
| `manifest.php` | 插件元信息描述 | 后台 `plugins.php` 扫描时跳过该插件目录 |
| `plugin.php` | 插件逻辑主文件，注册钩子回调 | 即使 `enabled_plugins` 加了也不会生效，`Hook::loadPlugins()` 会跳过 |

**可选文件**：

| 文件 | 作用 |
|------|------|
| `config.php` | 插件默认配置数组，入库追踪、可团队共享 |
| `config.local.php` | 用户本地覆盖配置，不入库（`.gitignore` 已包含 `*.local.php`），优先级高于 `config.php` |

### 完整目录结构

```
plugins/
  └── {slug}/                   插件 slug = 目录名
       ├── manifest.php         插件描述（必填）
       ├── plugin.php           插件主逻辑（必填）：加载配置 + 注册钩子
       ├── config.php           （可选）默认配置
       └── config.local.php     （可选）本地覆盖，不入库
```

---

## 7.2 manifest.php 约定

与主题 manifest 风格一致：纯 PHP 文件，`return` 一个关联数组描述插件身份。

### manifest.php 字段清单

| 字段 | 类型 | 必填 | 说明 |
|------|------|------|------|
| `name` | string | 是 | 插件显示名称（中文），后台列表标题 |
| `slug` | string | 是 | 插件 slug，应与目录名一致 |
| `version` | string | 是 | 语义化版本号，如 `1.0.0` |
| `author` | string | 是 | 作者名 |
| `homepage` | string | 是 | 插件主页或作者主页 URL |
| `description` | string | 是 | 一句话介绍插件功能与使用场景 |

### auto-slug manifest 示例

```php
<?php
return [
    'name'        => '自动 Slug（翻译 API）',
    'slug'        => 'auto-slug',
    'version'     => '1.0.0',
    'author'      => 'X-admin',
    'homepage'    => 'https://github.com/xfm0797/X-admin',
    'description' => '保存文章时自动调用翻译 API 将中文标题翻译为英文 slug。支持 MyMemory、百度、DeepL 多种翻译源。',
];
```

### example manifest 示例

```php
<?php
return [
    'name'        => '示例插件',
    'slug'        => 'example',
    'version'     => '1.0.0',
    'author'      => 'X-admin',
    'homepage'    => 'https://github.com/',
    'description' => '演示钩子系统：在页脚注入统计代码、为文章页添加阅读时间估算。',
];
```

### 后台 plugins.php 扫描流程

1. `Hook::scanPlugins()` 遍历 `PLUGINS_PATH` 所有一级子目录，`include manifest.php` 拿到描述数组；
2. 后台 `plugins.php` 读取 `setting('enabled_plugins', '[]')` JSON 字符串，`json_decode` 为已启用数组；
3. 每个插件判断：`in_array($slug, $enabled)`，显示「已启用」徽章或「启用」按钮；
4. 切换按钮提交 POST 到 `plugins.php?act=toggle` 写入 settings。

---

## 7.3 插件加载流程（Hook::loadPlugins）

插件加载发生在 `bootstrap.php` 中系统首次调用 `hook()` 时，完整步骤如下：

1. **读取启用列表**：`setting('enabled_plugins', '[]')`，`json_decode` 为数组 `$enabled`；
2. **遍历启用列表**：对目录名 `$name` 做 `basename($name)` 安全处理，拼接 `PLUGINS_PATH/$name/plugin.php`；
3. **读取并校验 manifest**：调用 `$this->loadManifest($dir)` 读 `manifest.php`，返回 null 则跳过；
4. **注册到已加载清单**：`$this->plugins[$name] = $manifest`；
5. **暴露全局 Hook 实例**：`$GLOBALS['xa_hook'] = $this`，让插件内 `xa_hook()` 便捷函数能找到当前 Hook 单例；
6. **include plugin.php**：在隔离的变量作用域中执行插件主文件，插件即可在顶部调用 `xa_hook()` 批量注册监听器。

### 关键安全约束

> **插件只有被加入 `enabled_plugins` JSON 数组才会加载**，只复制目录到 `plugins/` 下但不在后台点启用等于完全不生效。这避免了上传目录即执行的安全隐患。

---

## 7.4 两种钩子：Action vs Filter

### Action 钩子（Hook::fire）

- 无返回值：被调函数接收一个数组 `$params`；
- 多监听器顺序执行：按 `priority` 升序依次调用所有注册回调；
- 修改变量方式：通过 `$params` 数组内部字段的引用或直接修改数组对象内字段来影响外部逻辑。

### Filter 钩子（Hook::filter）

- 链式传值：第一个监听器接收 `$value`，返回处理后的值，传给第二个监听器，依次处理完返回最终值；
- 额外参数透传：`func_get_args()` 从第 2 个参数起（去掉 hook 名后）的所有参数会原样追加给每个回调，不参与链式处理。

### Action 注册示例：content.save

```php
xa_hook('content.save', function ($params) {
    $id   = $params['id'];
    $type = $params['type'];
    $data = &$params['data'];
    if ($type === 'article') {
        $data['title'] = '[博客] ' . $data['title'];
    }
}, 10);
```

### Filter 注册示例：slug.make

```php
xa_hook('slug.make', function ($base, $params) {
    $title = $params['title'] ?? '';
    $type  = $params['type']  ?? '';
    $date  = date('Ymd');
    if ($type === 'article') {
        return $date . '-' . $base;
    }
    return $base;
}, 10);
```

---

## 7.5 内置钩子清单（12 个）

| 序号 | 钩子名 | 类型 | 触发时机 | 参数 |
|------|--------|------|----------|------|
| 1 | `content.save` | Action | 保存文章/页面之前，DB 写操作之前 | `['data' => &$data, 'id' => $id, 'type' => 'article' / 'page']` |
| 2 | `content.delete` | Action | 删除内容之后（DB 删除成功，静态清理之前） | `['row' => $row]` 删除前查到的完整内容行 |
| 3 | `static.before` | Action | 全量生成 `generateAll()` 开始，prepareDirs 和 copyAssets 完成后、第一个页面渲染前 | `['scope' => 'all']` |
| 4 | `static.after` | Action | 全量生成所有子任务完成后，返回 $log 之前 | `['scope' => 'all', 'log' => &$log]` 可追加自定义日志 |
| 5 | `slug.make` | Filter | `make_slug()` 生成基础 slug 后、去重循环之前 | `($base, ['title', 'type', 'id', 'input'])` 返回处理后的 slug |
| 6 | `user.login` | Action | 登录成功后、写入 session 和 regenerate_id 之后 | `['user' => $row]` 完整用户行 |
| 7 | `user.logout` | Action | 调用 `Auth::logout()` 时、清空 session 之前 | `['user' => $user]` 当前登录用户 |
| 8 | `admin.sidebar` | Action | 后台 `admin_head()` 渲染侧边栏菜单闭合标签之前 | `[]` 可 echo 扩展后台菜单项 |
| 9 | `theme.header` | Action | 主题模板 `header.php` 的 `</head>` 标签之前 | `[]` 输出自定义脚本或样式 |
| 10 | `theme.footer` | Action | 主题模板 `footer.php` 的 `</body>` 标签之前 | `[]` 输出统计脚本或页脚文字 |
| 11 | `static.html` | Filter | `render()` 最终 HTML 写入文件前（头尾拼接完后） | `($html, $tpl, $vars)` 返回修改后的完整 HTML |
| 12 | `enabled_plugins` 变更 | 流程 | `plugins.php` 切换开关写入 settings JSON 后 | 下一次 bootstrap 时 `Hook::loadPlugins()` 自动生效 |

---

## 7.6 插件配置模式（auto-slug 示范）

### 第 1 步：config.php 写默认配置

插件目录中放置 `config.php`，`return` 完整的默认配置数组：

```php
<?php
return [
    'provider'   => 'auto',
    'mymemory'   => ['email' => ''],
    'baidu'      => ['appid' => '', 'secret' => ''],
    'deepl'      => [
        'api_key'  => '',
        'endpoint' => 'https://api-free.deepl.com/v2/translate',
    ],
    'max_length' => 60,
    'timeout'    => 10,
];
```

### 第 2 步：config.local.php 本地覆盖

用户复制为 `config.local.php` 填入自己的 API Key（`.gitignore` 包含 `*.local.php`，不入库）。

### 第 3 步：plugin.php 加载与注入

```php
$_cfgDefault = require __DIR__ . '/config.php';
$_cfgLocal   = is_file(__DIR__ . '/config.local.php') ? require __DIR__ . '/config.local.php' : [];
$_cfg        = array_merge($_cfgDefault, $_cfgLocal);

xa_hook('slug.make', function ($slug, $params) use ($_cfg) {
    // 回调里即可读取 $_cfg
});
```

嵌套数组场景推荐用 `array_replace_recursive` 代替简单 `array_merge`。

---

## 7.7 插件启用/停用数据流（plugins.php）

后台 `plugins.php` 的 `act=toggle` POST 处理流程：

1. **CSRF 校验**：`_init.php` 自动对所有 POST 执行 `Auth::csrfGuard()`；
2. **读当前启用列表**：`$list = json_decode(setting('enabled_plugins', '[]'), true) ?: []`；
3. **判断目标状态**：`$slug = basename(gp('slug'))`，在列表中则移除，不在则追加；
4. **写 settings**：`set_setting('enabled_plugins', json_encode($list))`；
5. **立即生效**：立刻调用 `hook()->loadPlugins()` 让本次后续操作可用新插件；
6. **全量重新生成**：`generateAll()` 保证所有旧缓存页面重新过插件过滤器；
7. **PRG 重定向**：`flash('ok', '...')`；`redirect('plugins.php')`。

---

## 7.8 完整插件示例：auto-slug 详解

auto-slug 监听 `slug.make` Filter，对中文标题调用翻译 API 生成语义化英文 slug。

### 整体判断逻辑

1. 尊重用户输入：手动输入 slug 且等于当前值，直接返回不覆盖；
2. 已有纯 ASCII slug（长度 >= 2）：跳过翻译直接返回；
3. 空标题：返回原 slug；
4. 按 `provider='auto'` 依次尝试翻译：MyMemory（可免注册）-> 百度（需配置）-> DeepL（需配置）-> MyMemory 兜底；
5. 翻译成功：`toSlug` 清洗后返回；
6. 翻译全部失败：调用系统内置 `zh2pinyin()` 回退拼音。

### AutoSlug_Translator 类 5 组静态方法详解

| 方法 | 可见性 | 说明 |
|------|--------|------|
| `translate($text, $cfg): string` | public | 主入口：根据 provider 调度；auto 模式按顺序遍历 `isConfigured`，最后兜底再试一次未配置的 MyMemory |
| `isConfigured($provider, $cfg): bool` | private | MyMemory 需 email 非空；百度需 appid+secret；DeepL 需 api_key |
| `callProvider($p, $text, $cfg, $timeout): string` | private | switch 分发到三种翻译函数，整体包 try-catch Throwable 避免网络异常中断保存 |
| `translateMyMemory/Baidu/DeepL` | private | 三种 HTTP 实现：MyMemory GET langpair=zh/en；百度 GET md5 sign；DeepL POST auth_key+text+ZH/EN |
| `toSlug($text, $maxLength): string` | public | 6 步清洗：小写 -> 标点转空格 -> 空格/下划线转 `-` -> 合并连字符 -> 去首尾 `-` -> 连字符边界截断 maxlength |
| `httpGet/httpPost` | private | 优先 curl（SSL 宽松、User-Agent、超时），curl 不可用走 `file_get_contents + stream_context` 回退；失败返回空串 |

---

## 7.9 插件开发最小骨架：example

### example/manifest.php 完整代码

```php
<?php
return [
    'name'        => '示例插件',
    'slug'        => 'example',
    'version'     => '1.0.0',
    'author'      => 'X-admin',
    'homepage'    => 'https://github.com/',
    'description' => '演示钩子系统：在页脚注入统计代码、为文章页添加阅读时间估算。',
];
```

### example/plugin.php 完整代码

```php
<?php
// 1) 主题底部注入统计代码
xa_hook('theme.footer', function (&$p) {
    echo "\n<!-- X-admin 示例插件 -->\n";
    echo "<script>console.log('X-admin example plugin loaded');</script>\n";
}, 10);

// 2) static.html Filter：文章页正文前插入阅读时间
xa_hook('static.html', function ($html, $tpl, $vars) {
    if ($tpl !== 'article.php' || empty($vars['item']['content_html'])) return $html;
    $text = strip_tags($vars['item']['content_html']);
    $text = preg_replace('/\s+/', '', $text);
    $len  = mb_strlen($text, 'UTF-8');
    $mins = max(1, (int)ceil($len / 400));
    $badge = '<div class="read-time" style="margin-bottom:16px;padding:8px 14px;background:#eef2ff;color:#4f46e5;border-radius:8px;display:inline-block;font-size:13px">预计阅读 '.$mins.' 分钟</div>';
    return preg_replace('/(<div class="article-content[^"]*")/', $badge . '$1', $html, 1);
}, 10);

// 3) 后台侧边栏扩展位
xa_hook('admin.sidebar', function (&$p) {
    // 可在此 echo 扩展 <li> 菜单项
}, 10);
```

### 命名约束：历史教训

> **插件中不能定义与系统类同名的类**（例如不能叫 `Generator`，系统已使用 `StaticGenerator` 命名）。项目早期踩过此坑：插件强行定义同名类会触发 PHP Fatal error 全站白屏。因此系统核心类统一加前缀：`Database / Auth / Hook / Markdown / StaticGenerator`；插件开发者请使用自定义前缀命名：`AutoSlug_Translator`、`MyPlugin_XXX`。