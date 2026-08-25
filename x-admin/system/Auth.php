<?php
/**
 * X-admin v0.1.5 认证与安全
 *
 * - 密码使用 password_hash (bcrypt)
 * - CSRF Token 生成与校验
 * - 登录限速（防爆破）
 */

class Auth
{
    /** 当前用户 */
    private static $user = null;

    /** 登录 */
    public static function login($username, $password) {
        $row = db()->one('SELECT * FROM users WHERE username = :u LIMIT 1', [':u' => $username]);
        if (!$row || !password_verify($password, $row['password'])) {
            return false;
        }
        // 状态正常
        if (!empty($row['status']) && $row['status'] != 1) return false;

        // 重新生成 session id 防固定
        session_regenerate_id(true);
        $_SESSION['uid'] = (int)$row['id'];
        $_SESSION['login_at'] = time();
        // 登录钩子
        hook()->fire('user.login', ['user' => $row]);
        self::$user = $row;
        return true;
    }

    /** 退出 */
    public static function logout() {
        hook()->fire('user.logout', ['user' => self::user()]);
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }

    /** 是否登录 */
    public static function check() {
        return !empty($_SESSION['uid']);
    }

    /** 当前用户数据 */
    public static function user() {
        if (self::$user !== null) return self::$user;
        if (!self::check()) return null;
        $u = db()->one('SELECT id, username, nickname, email, role, status FROM users WHERE id = :id', [':id' => (int)$_SESSION['uid']]);
        self::$user = $u ?: null;
        return self::$user;
    }

    /** 要求登录，未登录跳转 */
    public static function requireLogin() {
        if (self::check()) return;
        $to = urlencode($_SERVER['REQUEST_URI'] ?? '/admin/index.php');
        redirect(ADMIN_URL . '/login.php?redirect=' . $to);
    }

    /** 生成 CSRF Token */
    public static function csrfToken() {
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(16));
            $_SESSION['csrf_t'] = time();
        }
        return $_SESSION['csrf'];
    }

    /** 校验 CSRF Token */
    public static function csrfVerify($token) {
        if (empty($_SESSION['csrf']) || empty($token)) return false;
        if (time() - (int)($_SESSION['csrf_t'] ?? 0) > CSRF_EXPIRE) return false;
        return hash_equals($_SESSION['csrf'], (string)$token);
    }

    /** 输出隐藏表单字段 */
    public static function csrfField() {
        return '<input type="hidden" name="_csrf" value="' . e(self::csrfToken()) . '">';
    }

    /** 校验 POST 提交的 CSRF（失败则 419） */
    public static function csrfGuard() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!self::csrfVerify(post('_csrf'))) {
                http_response_code(419);
                die('419 页面已过期，请刷新后重试。');
            }
        }
    }

    /** 登录失败计数（简单限速，5 分钟 5 次） */
    public static function loginThrottle($username) {
        $key = 'lf_' . md5($username . ($_SERVER['REMOTE_ADDR'] ?? ''));
        $n = (int)($_SESSION[$key]['n'] ?? 0);
        $t = (int)($_SESSION[$key]['t'] ?? 0);
        if (time() - $t > 300) { $n = 0; }
        $n++;
        $_SESSION[$key] = ['n' => $n, 't' => time()];
        return $n > 5 ? false : true;
    }
}
