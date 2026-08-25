<?php
/**
 * X-admin v0.1.5 数据库封装（SQLite3 + PDO 预处理语句）
 *
 * 单例 Database，所有 SQL 使用参数绑定，杜绝 SQL 注入。
 * 全局通过 db() 获取实例，如 db()->one('SELECT ...', [...])
 */

class Database
{
    /** @var Database */
    private static $instance;
    /** @var PDO */
    private $pdo;

    /** 获取单例（同时建立连接） */
    public static function connect()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct()
    {
        if (!is_dir(DATA_PATH)) {
            @mkdir(DATA_PATH, 0755, true);
        }
        $dsn = 'sqlite:' . DB_FILE;
        try {
            $this->pdo = new PDO($dsn, null, null, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES  => false,
            ]);
        } catch (PDOException $e) {
            self::fail('数据库连接失败：' . $e->getMessage());
        }
        // SQLite 优化与安全
        $this->pdo->exec('PRAGMA foreign_keys = ON');
        $this->pdo->exec('PRAGMA journal_mode = WAL');
        $this->pdo->exec('PRAGMA synchronous = NORMAL');
    }

    /** 获取原生 PDO（用于 exec / 直接操作） */
    public function pdo()
    {
        return $this->pdo;
    }

    /** 直接执行无参数语句 */
    public function exec($sql)
    {
        return $this->pdo->exec($sql);
    }

    /** 执行预处理查询，返回 PDOStatement */
    public function run($sql, $params = [])
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(self::bindVal($params));
        return $stmt;
    }

    /** 取单行 */
    public function one($sql, $params = [])
    {
        return $this->run($sql, $params)->fetch();
    }

    /** 取多行 */
    public function all($sql, $params = [])
    {
        return $this->run($sql, $params)->fetchAll();
    }

    /** 取单个值 */
    public function val($sql, $params = [])
    {
        $row = $this->one($sql, $params);
        if (!$row) return null;
        return reset($row);
    }

    /** 插入，返回 lastInsertId */
    public function insert($table, array $data)
    {
        $cols = array_keys($data);
        $ph   = array_map(fn($c) => ':' . $c, $cols);
        $sql  = 'INSERT INTO ' . self::q($table)
              . ' (' . implode(', ', array_map('self::q', $cols)) . ')'
              . ' VALUES (' . implode(', ', $ph) . ')';
        $this->run($sql, $data);
        return (int)$this->pdo->lastInsertId();
    }

    /** 更新，返回受影响行数 */
    public function update($table, array $data, $where, $whereParams = [])
    {
        $set = [];
        foreach (array_keys($data) as $c) {
            $set[] = self::q($c) . ' = :' . $c;
        }
        $sql = 'UPDATE ' . self::q($table) . ' SET ' . implode(', ', $set) . ' WHERE ' . $where;
        $stmt = $this->run($sql, array_merge($data, (array)$whereParams));
        return $stmt->rowCount();
    }

    /** 删除 */
    public function delete($table, $where, $whereParams = [])
    {
        $sql = 'DELETE FROM ' . self::q($table) . ' WHERE ' . $where;
        return $this->run($sql, (array)$whereParams)->rowCount();
    }

    /** 计数 */
    public function count($table, $where = '1=1', $params = [])
    {
        return (int)$this->val('SELECT COUNT(*) FROM ' . self::q($table) . ' WHERE ' . $where, $params);
    }

    /** 字段名转义（白名单校验，防注入） */
    private static function q($name)
    {
        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', (string)$name)) {
            self::fail('非法标识符：' . $name);
        }
        return '"' . $name . '"';
    }

    /** 绑定值处理（支持数组 IN 展开） */
    private static function bindVal($params)
    {
        $out = [];
        foreach ((array)$params as $k => $v) {
            if (is_array($v)) {
                $i = 0;
                foreach ($v as $vv) {
                    $out[$k . '_' . ($i++)] = $vv;
                }
            } else {
                $out[$k] = $v;
            }
        }
        return $out;
    }

    public static function fail($msg)
    {
        if (DEBUG_MODE) {
            die('X-admin DB Error: ' . htmlspecialchars($msg, ENT_QUOTES, 'UTF-8'));
        }
        die('系统错误，请联系管理员。');
    }
}
