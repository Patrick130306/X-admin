<?php
/**
 * Auto Slug 插件配置
 *
 * 翻译 API 选择（按优先级自动尝试）：
 *   - MyMemory：免费，无需 API Key，有频率限制（每天 5000 字）
 *   - 百度翻译：需 APP ID + Secret，免费额度充足
 *   - DeepL：需 API Key，翻译质量最高
 *
 * 将本文件另存为 config.local.php 可覆盖默认配置（不会被版本管理覆盖）。
 */

return [
    // 翻译源：'mymemory' | 'baidu' | 'deepl' | 'auto'
    // 'auto' 会按以下顺序尝试：mymemory → baidu → deepl
    'provider' => 'auto',

    // MyMemory（免费，无需注册）
    'mymemory' => [
        'email' => '',       // 可选，填邮箱可提高频率限制
    ],

    // 百度翻译（https://fanyi-api.baidu.com/）
    'baidu' => [
        'appid'  => '',
        'secret' => '',
    ],

    // DeepL（https://www.deepl.com/pro-api）
    'deepl' => [
        'api_key' => '',
        // 免费版用 'https://api-free.deepl.com/v2/translate'，Pro 版用 'https://api.deepl.com/v2/translate'
        'endpoint' => 'https://api-free.deepl.com/v2/translate',
    ],

    // slug 最大长度（翻译结果过长时截断）
    'max_length' => 60,

    // 超时时间（秒）
    'timeout' => 10,
];
