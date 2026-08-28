<?php
/**
 * Auto Slug 插件入口
 *
 * 监听 slug.make 过滤钩子，当标题含中文时自动调用翻译 API 翻译为英文，生成语义化 slug。
 *
 * 翻译源优先级：
 *   1. MyMemory（免费无需注册，默认）
 *   2. 百度翻译（需配置 APP ID + Secret）
 *   3. DeepL（需配置 API Key）
 *
 * 如果所有翻译源都失败，回退到系统内置的拼音转写（zh2pinyin）。
 */

// 加载配置（优先使用 config.local.php）
$_cfgDefault = require __DIR__ . '/config.php';
$_cfgLocal   = is_file(__DIR__ . '/config.local.php') ? require __DIR__ . '/config.local.php' : [];
$_cfg        = array_merge($_cfgDefault, $_cfgLocal);

xa_hook('slug.make', function ($slug, $params) use ($_cfg) {
    // 用户手动输入了 slug 且不是纯拼音回退值 → 尊重用户输入，不覆盖
    if (!empty($params['input']) && $params['input'] === $slug) {
        return $slug;
    }

    // slug 已经是纯 ASCII 英文（make_slug 已提取出英文部分）→ 不需要翻译
    if (preg_match('/^[a-z0-9\-]+$/', $slug) && strlen($slug) >= 2) {
        return $slug;
    }

    $title = $params['title'] ?? '';
    if ($title === '') return $slug;

    // 调用翻译 API
    $translated = AutoSlug_Translator::translate($title, $_cfg);

    if ($translated !== '') {
        // 清洗翻译结果为 slug 格式
        $newSlug = AutoSlug_Translator::toSlug($translated, $_cfg['max_length'] ?? 60);
        if ($newSlug !== '') return $newSlug;
    }

    // 所有翻译源失败 → 回退到拼音
    if (!function_exists('zh2pinyin')) {
        require_once SYSTEM_PATH . '/pinyin.php';
    }
    $pinyin = zh2pinyin(strtolower($title));
    $pinyin = preg_replace('/[^a-z0-9\-]+/', '', $pinyin);
    $pinyin = preg_replace('/-+/', '-', $pinyin);
    $pinyin = trim($pinyin, '-');
    return $pinyin !== '' ? $pinyin : $slug;
}, 10);

/**
 * 翻译工具类
 */
class AutoSlug_Translator
{
    /** 主翻译入口：按配置的 provider 顺序尝试 */
    public static function translate(string $text, array $cfg): string
    {
        $provider = $cfg['provider'] ?? 'auto';
        $timeout  = $cfg['timeout'] ?? 10;

        if ($provider === 'auto') {
            // 按 MyMemory → 百度 → DeepL 顺序尝试
            foreach (['mymemory', 'baidu', 'deepl'] as $p) {
                if (self::isConfigured($p, $cfg)) {
                    $result = self::callProvider($p, $text, $cfg, $timeout);
                    if ($result !== '') return $result;
                }
            }
            // MyMemory 即使没配置 email 也能用，最后兜底尝试
            if (!self::isConfigured('mymemory', $cfg)) {
                $result = self::callProvider('mymemory', $text, $cfg, $timeout);
                if ($result !== '') return $result;
            }
            return '';
        }

        return self::callProvider($provider, $text, $cfg, $timeout);
    }

    /** 检查某翻译源是否已配置 */
    private static function isConfigured(string $provider, array $cfg): bool
    {
        switch ($provider) {
            case 'mymemory':
                return !empty($cfg['mymemory']['email']);
            case 'baidu':
                return !empty($cfg['baidu']['appid']) && !empty($cfg['baidu']['secret']);
            case 'deepl':
                return !empty($cfg['deepl']['api_key']);
        }
        return false;
    }

    /** 调用指定翻译源 */
    private static function callProvider(string $provider, string $text, array $cfg, int $timeout): string
    {
        try {
            switch ($provider) {
                case 'mymemory':
                    return self::translateMyMemory($text, $cfg['mymemory']['email'] ?? '', $timeout);
                case 'baidu':
                    return self::translateBaidu($text, $cfg['baidu']['appid'] ?? '', $cfg['baidu']['secret'] ?? '', $timeout);
                case 'deepl':
                    return self::translateDeepL($text, $cfg['deepl']['api_key'] ?? '', $cfg['deepl']['endpoint'] ?? '', $timeout);
            }
        } catch (Throwable $e) {
            // 网络异常等 → 返回空，回退到下一个翻译源或拼音
            return '';
        }
        return '';
    }

    /**
     * MyMemory 翻译 API（免费，无需注册）
     * https://mymemory.translated.net/doc/spec.php
     */
    private static function translateMyMemory(string $text, string $email, int $timeout): string
    {
        if (mb_strlen($text, 'UTF-8') > 500) $text = mb_substr($text, 0, 500, 'UTF-8');

        $url = 'https://api.mymemory.translated.net/get?q=' . urlencode($text) . '&langpair=zh|en';
        if ($email) $url .= '&de=' . urlencode($email);

        $json = self::httpGet($url, $timeout);
        if ($json === '') return '';

        $data = json_decode($json, true);
        if (isset($data['responseData']['translatedText'])) {
            return trim($data['responseData']['translatedText']);
        }
        return '';
    }

    /**
     * 百度翻译 API
     * https://fanyi-api.baidu.com/doc/21
     */
    private static function translateBaidu(string $text, string $appid, string $secret, int $timeout): string
    {
        if (!$appid || !$secret) return '';
        if (mb_strlen($text, 'UTF-8') > 1000) $text = mb_substr($text, 0, 1000, 'UTF-8');

        $salt = md5(uniqid('', true));
        $sign = md5($appid . $text . $salt . $secret);
        $url = 'https://fanyi-api.baidu.com/api/trans/vip/translate'
            . '?q=' . urlencode($text)
            . '&from=zh&to=en&appid=' . urlencode($appid)
            . '&salt=' . $salt . '&sign=' . $sign;

        $json = self::httpGet($url, $timeout);
        if ($json === '') return '';

        $data = json_decode($json, true);
        if (isset($data['trans_result']) && is_array($data['trans_result'])) {
            $parts = array_column($data['trans_result'], 'dst');
            return implode(' ', $parts);
        }
        return '';
    }

    /**
     * DeepL 翻译 API
     * https://www.deepl.com/docs-api/
     */
    private static function translateDeepL(string $text, string $apiKey, string $endpoint, int $timeout): string
    {
        if (!$apiKey || !$endpoint) return '';

        $body = http_build_query([
            'auth_key'    => $apiKey,
            'text'        => $text,
            'source_lang' => 'ZH',
            'target_lang' => 'EN',
        ]);

        $json = self::httpPost($endpoint, $body, $timeout);
        if ($json === '') return '';

        $data = json_decode($json, true);
        if (isset($data['translations']) && is_array($data['translations'])) {
            $parts = array_column($data['translations'], 'text');
            return implode(' ', $parts);
        }
        return '';
    }

    /** 将翻译结果清洗为 slug */
    public static function toSlug(string $text, int $maxLength = 60): string
    {
        $text = strtolower(trim($text));
        // 标点符号 → 空格
        $text = preg_replace('/[^\w\s-]+/u', ' ', $text);
        // 空格/下划线 → 连字符
        $text = preg_replace('/[\s_]+/', '-', $text);
        // 合并多个连字符
        $text = preg_replace('/-+/', '-', $text);
        $text = trim($text, '-');
        // 截断到最大长度（在连字符边界）
        if (strlen($text) > $maxLength) {
            $text = substr($text, 0, $maxLength);
            $pos = strrpos($text, '-');
            if ($pos !== false) $text = substr($text, 0, $pos);
        }
        return $text;
    }

    /** HTTP GET 请求 */
    private static function httpGet(string $url, int $timeout): string
    {
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => $timeout,
                CURLOPT_CONNECTTIMEOUT => $timeout,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_USERAGENT      => 'X-admin AutoSlug Plugin/1.0',
            ]);
            $result = curl_exec($ch);
            $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            return ($code === 200 && $result !== false) ? $result : '';
        }
        // file_get_contents 回退
        $ctx = stream_context_create(['http' => ['timeout' => $timeout, 'ignore_errors' => true]]);
        $result = @file_get_contents($url, false, $ctx);
        return $result !== false ? $result : '';
    }

    /** HTTP POST 请求 */
    private static function httpPost(string $url, string $body, int $timeout): string
    {
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => $timeout,
                CURLOPT_CONNECTTIMEOUT => $timeout,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => $body,
                CURLOPT_USERAGENT      => 'X-admin AutoSlug Plugin/1.0',
            ]);
            $result = curl_exec($ch);
            $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            return ($code === 200 && $result !== false) ? $result : '';
        }
        // file_get_contents 回退
        $opts = ['http' => [
            'method'  => 'POST',
            'header'  => "Content-Type: application/x-www-form-urlencoded\r\n",
            'content' => $body,
            'timeout' => $timeout,
            'ignore_errors' => true,
        ]];
        $result = @file_get_contents($url, false, stream_context_create($opts));
        return $result !== false ? $result : '';
    }
}
