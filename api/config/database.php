<?php
// ============================================================
// LMSNow - Database Connection (PDO Singleton)
// ============================================================

class Database
{
    private static ?PDO $instance = null;

    private static array $config = [
        'host'    => '127.0.0.1',
        'port'    => '3306',
        'dbname'  => 'lmsnow',
        'charset' => 'utf8mb4',
        'user'    => 'root',
        'pass'    => '',
    ];

    public static function getInstance(): PDO
    {
        if (self::$instance === null) {
            $cfg = self::$config;

            // Allow environment overrides
            if ($h = getenv('DB_HOST'))   $cfg['host']   = $h;
            if ($p = getenv('DB_PORT'))   $cfg['port']   = $p;
            if ($d = getenv('DB_NAME'))   $cfg['dbname'] = $d;
            if ($u = getenv('DB_USER'))   $cfg['user']   = $u;
            if ($pw = getenv('DB_PASS'))  $cfg['pass']   = $pw;

            $dsn = "mysql:host={$cfg['host']};port={$cfg['port']};dbname={$cfg['dbname']};charset={$cfg['charset']}";
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];

            self::$instance = new PDO($dsn, $cfg['user'], $cfg['pass'], $options);
        }

        return self::$instance;
    }

    public static function query(string $sql, array $params = []): \PDOStatement
    {
        $stmt = self::getInstance()->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }
}
