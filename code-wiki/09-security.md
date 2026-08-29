# 09 - 安全机制

## 9.1 防 SQL 注入（Database 层）

3 层防护：
1. **全预处理**：所有用户参与值都通过 PDOStatement::execute($params) 绑定，绝不字符串拼接；
2. **字段名白名单正则**：`/^[A-Za-z_][A-Za-z0-9_]*$/` 校验所有表名/列名，非法标识符立即终止请求；
3. **关闭仿真预处理**：`PDO::ATTR_EMULATE_PREPARES=false`，强制 SQLite 原生预处理避免边界 case 注入。

错误写法 `SELECT * FROM t WHERE slug=$slug`；正确写法 `SELECT * FROM t WHERE slug=:s` + `[':s'=>$slug]`。

---

## 9.2 CSRF 防护（Auth 层）

机制：
1. 登录后 Session 中生成 32 字节随机 hex CSRF token 附时间戳；
2. 每张表单用 `Auth::csrfField()` 输出 `<input name=_csrf value=...>` 隐藏字段；AJAX 请求头 `X-CSRF-Token`；
3. `Auth::csrfGuard()` 自动处理所有后台 POST：AJAX 校验失败返回 JSON 419，普通表单失败走 302+重定向+flash 页面过期提示，**绝不白屏**；
4. 过期时长 CSRF_EXPIRE=3600s（1 小时）；
5. 编辑器长时间停留时 `admin.js` AJAX 轮询 `api/csrf.php` 刷新 token，避免保存失败；
6. 额外 Referer 同源校验 + CR/LF 过滤防响应拆分攻击。

---

## 9.3 XSS 防护

1. **模板输出全转义**：所有用户输入变量都通过 `e($s)=htmlspecialchars ENT_QUOTES | ENT_SUBSTITUTE UTF-8`，禁止 `<?= $var ?>` 直接输出；
2. **Markdown 解析安全**：先 `htmlspecialchars` 再处理语法，代码块独立提取保护；链接 `safeUrl()` 过滤 `javascript:/vbscript:/data:` 协议统一改写为 `#`；
3. **菜单 URL 录入校验**：`menus.php` 录入时判断外链必须 `http(s)://`，内链禁止协议前缀且禁止 `..` 穿越；
4. **友情链接协议白名单**：`links.php` 要求必须 `https?://` 开头；
5. **文件下载头部安全**：Content-Disposition 文件名通过 RFC5987 转义；下载 DB 二进制时强制 `Content-Type: application/octet-stream` 不让浏览器解析成 HTML。

---

## 9.4 登录安全（防爆破 + Session）

1. `password_hash` 使用 `PASSWORD_BCRYPT`（自动加盐，cost 默认 10），绝不明文或 MD5；
2. 登录成功 `session_regenerate_id(true)` 防固定会话攻击；
3. Session cookie 始终 httponly；HTTPS 环境额外 `secure + SameSite=Strict`；
4. `Auth::loginThrottle($username)`：按 `用户名+IP` md5 做 key，5 分钟失败 >5 次拒绝，防暴力破解；
5. 退出：清空 SESSION + 删除 cookie（仅 `ini_get session.use_cookies` 为真时才删）+ `session_destroy()`；
6. 默认管理员 `DEFAULT_ADMIN_PASS='admin888'` 仅首次安装初始化用，install 完成后提示「立即修改默认密码」，后台首页也显示红色警示。

---

## 9.5 文件上传安全（api/upload.php）

5 层校验：
1. **扩展名白名单 26 种**：图片类（jpg/jpeg/png/gif/webp/svg/ico/bmp）+ 文件类（pdf/zip/rar/7z/txt/md/doc/docx/xls/xlsx/ppt/pptx/mp4/mp3/wav/csv/json/xml/tar/gz）；
2. **大小限制 20MB**：超限立即拒绝；
3. **MIME 真实验证**：`mime_content_type($tmp)` 读二进制；图片类强制匹配 `image/*` 白名单（SVG 特殊豁免但扫描 `<script>`/`<!ENTITY`）；
4. **存放目录安全**：按 `uploads/YYYY/MM/` 分目录；文件名 = `YmdHis` + 6 字节随机十六进制 + 原扩展名；禁止脚本执行；
5. **写入 uploads 表**：`name / size / mime / path` 入库。

返回 JSON `{ok, url, name, size, mime}`，`url` 为相对站点根路径。

---

## 9.6 目录保护（.htaccess）

多级 Apache 保护：
1. `x-admin/.htaccess`：禁止对 `system/ data/ plugins/ themes/` 非公开目录的直接访问；仅允许 `admin/` 被访问（admin 目录本身有 Auth 鉴权）；
2. `x-admin/system/.htaccess` + `x-admin/data/.htaccess`：各一行 `Require all denied`，彻底禁止 Web 访问 DB 文件和核心类；
3. 项目附带 `nginx.conf.example` 提供等价 `location` deny 规则；
4. 静态输出目录 dist/ 全是 HTML/CSS/JS/图片，没有 PHP 可执行入口。

---

## 9.7 目录穿越 & RCE 防护

1. `safe_path($base, $name)`：`basename($name)` 过滤文件名，去掉所有路径成分；
2. `menus.php` 内部链接：`ltrim($url,'/')` 且禁止字符串包含 `..`；
3. 插件/主题 include：`Hook::loadPlugins` 中 `$dir = PLUGINS_PATH.'/'.basename($name)`，仅在合法目录内 include；
4. 代码全局搜索确认：无 `eval()`、无 `system()/exec()/shell_exec()`、无 `$$` 可变变量；
5. `build.php` 安全校验：`$outputAbs !== $repoRoot && !== __DIR__`，禁止输出到仓库根/代码根，防止误删源码。

---

## 9.8 静态层安全性

对外发布的站点是纯 HTML 产物——这本身就是最大的安全：**没有任何 PHP 暴露面**。攻击者无法通过 URL GET 参数做 SQL 注入、无法上传 PHP 马执行、无法调用系统命令。即使后台管理员被社工，后台入口也被 Auth 认证 + CSRF + 限速 三层保护。

---

## 9.9 加固建议（可选）

生产环境推荐的进一步措施：
1. 后台单独绑定子域名 + Nginx `allow` 管理员 IP 白名单；后台路径可重命名 `x-admin/` 为自定义路径（同步改 ADMIN_URL + .htaccess）；
2. HTTPS 全站：开启后自动激活 session.cookie_secure + SameSite=Strict；
3. SQLite 加密扩展（SQLite3 Encryption Extension）：在 `config.php` 填 DB_KEY；
4. 修改默认管理员用户名 `admin` 为自定义用户名（users 表 username 唯一）；
5. 启用 `DEBUG_MODE=false`（默认），避免 PHP 错误路径泄露；
6. `uploads/` 目录配合 Nginx `location ~ \.php$ { deny all; }` 禁止脚本执行（虽已重命名但双保险）；
7. GitHub 仓库不包含真实的 xadmin.db 和 config.local.php（`.gitignore` 已包含 `data/xadmin.db` 和 `*.local.php`）。

