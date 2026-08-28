<?php
/**
 * X-admin v0.1.6 钩子/插件系统
 *
 * 钩子点示例（系统内置）：
 *   content.save        保存文章/页面时
 *   content.delete      删除内容时
 *   static.before       生成静态页前
 *   static.after        生成静态页后
 *   slug.make           生成 slug 时（filter，可修改返回值）
 *   user.login          用户登录
 *   user.logout         用户退出
 *   admin.sidebar       后台侧边栏扩展
 *   theme.header        模板头部输出
 *   theme.footer        模板底部输出
 *
 * 插件以目录形式存放于 plugins/ 下，每个插件含 plugin.php（入口）与 manifest.php（描述）。
 */

class Hook
{
    /** @var array hook => [[callback, priority]] */
    private $hooks = [];
    /** @var array 已加载插件清单 */
    private $plugins = [];

    /** 注册监听 */
    public function register($hook, $callback, $priority = 10) {
        $this->hooks[$hook][] = [$callback, (int)$priority];
    }

    /** 触发动作钩子（无返回值，可通过数组内的引用修改外部变量） */
    public function fire($hook, array $params = []) {
        if (empty($this->hooks[$hook])) return;
        $list = $this->hooks[$hook];
        usort($list, fn($a, $b) => $a[1] <=> $b[1]);
        foreach ($list as $item) {
            ($item[0])($params);
        }
    }

    /** 过滤钩子（链式处理返回值） */
    public function filter($hook, $value) {
        if (empty($this->hooks[$hook])) return $value;
        $list = $this->hooks[$hook];
        usort($list, fn($a, $b) => $a[1] <=> $b[1]);
        $args = func_get_args();
        array_shift($args); // 移除 hook 名
        $args[0] = $value;
        foreach ($list as $item) {
            $args[0] = call_user_func_array($item[0], $args);
        }
        return $args[0];
    }

    /** 是否注册了钩子 */
    public function has($hook) {
        return !empty($this->hooks[$hook]);
    }

    /** 加载所有"已启用"的插件 */
    public function loadPlugins() {
        if (!is_dir(PLUGINS_PATH)) return;
        // 从 settings 读取已启用列表
        $enabled = @json_decode(setting('enabled_plugins', '[]') ?: setting('enabled_plugins', '[]'), true) ?: [];
        if (empty($enabled)) return;

        foreach ($enabled as $name) {
            $dir = PLUGINS_PATH . '/' . basename($name);
            $file = $dir . '/plugin.php';
            if (!is_file($file)) continue;
            $manifest = $this->loadManifest($dir);
            if (!$manifest) continue;
            $this->plugins[$name] = $manifest;
            // 插件命名空间隔离：暴露 $hook 供其注册
            $hook = $this;
            $GLOBALS['xa_hook'] = $hook;
            include $file;
        }
    }

    /** 读取插件描述 */
    private function loadManifest($dir) {
        $f = $dir . '/manifest.php';
        if (!is_file($f)) return null;
        return include $f;
    }

    /** 扫描所有插件（用于后台列表） */
    public function scanPlugins() {
        $list = [];
        if (!is_dir(PLUGINS_PATH)) return $list;
        foreach (scandir(PLUGINS_PATH) as $name) {
            if ($name[0] === '.') continue;
            $dir = PLUGINS_PATH . '/' . $name;
            if (!is_dir($dir)) continue;
            $m = $this->loadManifest($dir);
            if ($m) {
                $list[$name] = $m;
            }
        }
        return $list;
    }

    public function loaded() {
        return $this->plugins;
    }
}

/** 插件内便捷注册函数 */
function xa_hook($name, $cb, $priority = 10) {
    if (isset($GLOBALS['xa_hook'])) {
        $GLOBALS['xa_hook']->register($name, $cb, $priority);
    }
}
