# 插件开发

X-admin 通过钩子（Hook）系统实现插件化扩展。插件位于 `x-admin/plugins/` 目录下，每个插件一个子目录。

## 插件目录结构

```
x-admin/plugins/your-plugin/
├── manifest.php          # 插件描述文件（必须）
├── plugin.php            # 插件入口文件（必须）
├── config.php            # 插件默认配置（可选）
└── config.local.php      # 本地覆盖配置（可选，不纳入版本管理）
```

## manifest.php

```php
<?php
return [
    'name'        => '插件名称',
    'slug'        => 'your-plugin',    // 必须与目录名一致
    'version'     => '1.0.0',
    'author'      => '作者',
    'homepage'    => 'https://example.com',
    'description' => '插件功能描述',
];
```

## plugin.php

插件入口文件，通过 `xa_hook()` 函数注册钩子监听器：

```php
<?php
/**
 * Your Plugin
 * 在文件顶部编写插件说明
 */

// 监听动作钩子（fire）
xa_hook('hook.name', function (&$params) {
    // 执行操作
}, 10);  // 第三个参数是优先级，默认 10，数字越小越先执行

// 监听过滤钩子（filter）
xa_hook('filter.name', function ($value, $extra) {
    // 修改并返回值
    return $modifiedValue;
}, 10);
```

## 钩子系统

### 钩子类型

| 类型 | 方法 | 说明 |
|------|------|------|
| 动作钩子 | `hook()->fire($name, $params)` | 执行动作，无返回值，通过引用修改参数 |
| 过滤钩子 | `hook()->filter($name, $value)` | 链式过滤，返回修改后的值 |

### 注册钩子

在 `plugin.php` 中使用 `xa_hook()` 函数：

```php
// 注册动作钩子
xa_hook('content.save', function (&$params) {
    // $params 是关联数组，包含 data, id, type
    $params['data']['title'] .= ' [已处理]';
}, 10);

// 注册过滤钩子
xa_hook('slug.make', function ($slug, $params) {
    // $slug 是当前值，$params 包含 title, type, id, input
    if (需要修改) {
        return 新slug;
    }
    return $slug;  // 不修改则原样返回
}, 10);
```

### 系统内置钩子点

| 钩子名 | 类型 | 参数 | 触发时机 |
|--------|------|------|---------|
| `content.save` | fire | `['data'=>&$data, 'id'=>$id, 'type'=>'article'/'page']` | 保存文章/页面时 |
| `content.delete` | fire | `['id'=>$id, 'row'=>$row]` | 删除内容时 |
| `slug.make` | filter | `($slug, ['title'=>$title, 'type'=>$type, 'id'=>$id, 'input'=>$input])` | 生成 slug 时 |
| `static.before` | fire | `['scope'=>'all'/'content']` | 静态生成前 |
| `static.after` | fire | `['scope'=>..., 'log'=>&$log]` | 静态生成后 |
| `static.html` | filter | `($html, $tpl, $vars)` | HTML 生成后输出前 |
| `user.login` | fire | `['user'=>$user]` | 用户登录后 |
| `user.logout` | fire | `[]` | 用户退出时 |
| `admin.sidebar` | fire | `[&$params]` | 后台侧边栏渲染时 |
| `theme.header` | fire | `[&$params]` | 模板头部输出时 |
| `theme.footer` | fire | `[&$params]` | 模板底部输出时 |

### 钩子优先级

- 优先级为整数，默认 10
- 数字越小越先执行
- 同一优先级按注册顺序执行

## 插件配置

### config.php（默认配置）

```php
<?php
return [
    'api_key' => '',
    'timeout' => 10,
    'max_length' => 60,
];
```

### config.local.php（本地覆盖）

```php
<?php
// 此文件不纳入版本管理，用于覆盖默认配置
return [
    'api_key' => 'your-actual-api-key',
];
```

### 在 plugin.php 中加载配置

```php
$_cfgDefault = require __DIR__ . '/config.php';
$_cfgLocal   = is_file(__DIR__ . '/config.local.php') ? require __DIR__ . '/config.local.php' : [];
$_cfg        = array_merge($_cfgDefault, $_cfgLocal);

// 使用配置
$apiKey = $_cfg['api_key'] ?? '';
```

## 插件中可用的全局函数

### 数据库操作

```php
db()->one($sql, $params);      // 查询单行
db()->all($sql, $params);      // 查询多行
db()->val($sql, $params);     // 查询单个值
db()->insert($table, $data);  // 插入
db()->update($table, $data, $where, $params); // 更新
db()->delete($table, $where, $params);         // 删除
db()->count($table, $where);  // 计数
```

### 系统函数

```php
setting($key, $default);      // 读取系统设置
post($key, $default);         // 获取 POST 参数
e($string);                   // HTML 转义
make_slug($str, $fallback);   // 生成 slug
md_to_html($markdown);        // Markdown 转 HTML
```

### 认证

```php
Auth::check();                // 是否已登录
Auth::user();                 // 获取当前用户
Auth::csrfToken();            // 获取 CSRF Token
```

## 完整插件示例：auto-slug

以下是一个完整的插件示例，展示如何调用翻译 API 自动生成英文 slug：

### manifest.php

```php
<?php
return [
    'name'        => '自动 Slug（翻译 API）',
    'slug'        => 'auto-slug',
    'version'     => '1.0.0',
    'author'      => 'X-admin',
    'description' => '保存文章时自动调用翻译 API 将中文标题翻译为英文 slug。',
];
```

### plugin.php（核心逻辑）

```php
<?php
// 加载配置
$_cfgDefault = require __DIR__ . '/config.php';
$_cfgLocal   = is_file(__DIR__ . '/config.local.php') ? require __DIR__ . '/config.local.php' : [];
$_cfg        = array_merge($_cfgDefault, $_cfgLocal);

// 监听 slug.make 过滤钩子
xa_hook('slug.make', function ($slug, $params) use ($_cfg) {
    // 1. 用户手动输入了 slug → 尊重用户输入
    if (!empty($params['input']) && $params['input'] === $slug) {
        return $slug;
    }

    // 2. slug 已经是纯英文 → 不需要翻译
    if (preg_match('/^[a-z0-9\-]+$/', $slug) && strlen($slug) >= 2) {
        return $slug;
    }

    // 3. 调用翻译 API
    $translated = MyTranslator::translate($params['title'], $_cfg);
    if ($translated !== '') {
        $newSlug = MyTranslator::toSlug($translated);
        if ($newSlug !== '') return $newSlug;
    }

    // 4. 翻译失败 → 回退到拼音
    if (!function_exists('zh2pinyin')) {
        require_once SYSTEM_PATH . '/pinyin.php';
    }
    $pinyin = zh2pinyin(strtolower($params['title']));
    return preg_replace('/[^a-z0-9\-]+/', '', $pinyin) ?: $slug;
}, 10);
```

### 工作流程

```
标题 "关于我们"
  │
  ├─ make_slug() 生成基础 slug
  │   → 含英文？提取英文
  │   → 纯中文？转拼音 → "guan-yu-wo-men"
  │
  ├─ slug.make filter 拦截
  │   ├─ slug 已是纯英文？→ 跳过
  │   ├─ 用户手动输入？→ 跳过
  │   ├─ 调用翻译 API：
  │   │   ├─ MyMemory（免费，无需注册）
  │   │   ├─ 百度翻译（需 APP ID）
  │   │   └─ DeepL（需 API Key）
  │   ├─ 翻译成功 → toSlug() 清洗 → "about-us"
  │   └─ 翻译失败 → 回退拼音 → "guan-yu-wo-men"
  │
  └─ 去重检查 → 写入数据库
```

## 插件管理

### 启用/停用插件

后台 → 插件管理页面：
- 点击「启用」激活插件（加载 `plugin.php`）
- 点击「停用」禁用插件（不加载）
- 启用状态存储在 `settings` 表的 `enabled_plugins` 字段

### 删除插件

点击「删除」会删除整个插件目录。

## 创建新插件步骤

1. 在 `x-admin/plugins/` 下创建插件目录（如 `my-plugin`）
2. 创建 `manifest.php` 描述文件
3. 创建 `plugin.php` 入口文件，用 `xa_hook()` 注册钩子
4. （可选）创建 `config.php` 配置文件
5. 在后台 → 插件管理中启用插件

## 插件开发注意事项

- 插件文件中的类名应加前缀避免冲突（如 `AutoSlug_Translator`）
- 网络请求需设置超时，并捕获异常回退
- 插件不应修改核心文件，只通过钩子扩展
- 配置文件提供 `config.local.php` 覆盖机制，API Key 等敏感信息放此文件
