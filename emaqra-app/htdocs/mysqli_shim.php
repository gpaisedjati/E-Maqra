<?php
/**
 * SQLite shim for E-Maqra' — defines _eq_* functions used by the patched PHP files.
 * All names intentionally different from PHP's built-in mysqli_* so they never conflict.
 * Safe to include multiple times — every declaration is guarded.
 */

if (!defined('EMAQRA_DB_PATH')) {
    define('EMAQRA_DB_PATH', __DIR__ . '/../emaqra.sqlite');
}

// ── PDO wrapper ──────────────────────────────────────────────────────────────

if (!class_exists('_EqPDO')) {
    class _EqPDO {
        public PDO $pdo;
        public string $last_error   = '';
        public int    $affected_rows = 0;
        public        $insert_id    = 0;

        public function __construct(string $path) {
            if (!file_exists($path)) {
                die("E-Maqra' database not found: $path");
            }
            $this->pdo = new PDO('sqlite:' . $path);
            $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_SILENT);
            $this->pdo->exec('PRAGMA journal_mode=WAL');
            $this->pdo->exec('PRAGMA foreign_keys=OFF');
        }

        public function query(string $sql): object|bool {
            $stmt = $this->pdo->prepare($sql);
            if ($stmt === false) {
                $this->last_error = ($this->pdo->errorInfo()[2] ?? 'prepare failed');
                return false;
            }
            if (!$stmt->execute()) {
                $this->last_error = ($stmt->errorInfo()[2] ?? 'execute failed');
                return false;
            }
            $this->last_error    = '';
            $this->affected_rows = $stmt->rowCount();
            $this->insert_id     = $this->pdo->lastInsertId() ?: 0;
            return new _EqResult($stmt->fetchAll(PDO::FETCH_BOTH), $this->affected_rows);
        }

        public function escape(string $s): string {
            return str_replace(
                ["\\", "\0", "\n", "\r", "'",  '"',  "\x1a"],
                ["\\\\","\\0","\\n","\\r","\\'","\\\"","\\Z"],
                $s
            );
        }
    }
}

// ── Result wrapper ───────────────────────────────────────────────────────────

if (!class_exists('_EqResult')) {
    class _EqResult {
        private array $rows;
        private int   $cur = 0;
        public  int   $num_rows;
        public  int   $affected_rows;

        public function __construct(array $rows, int $aff = 0) {
            $this->rows          = $rows;
            $this->num_rows      = count($rows);
            $this->affected_rows = $aff;
        }

        private function assoc(array $row): array {
            return array_filter($row, 'is_string', ARRAY_FILTER_USE_KEY);
        }
        private function num(array $row): array {
            return array_filter($row, 'is_int', ARRAY_FILTER_USE_KEY);
        }

        public function fetch_assoc(): ?array {
            if ($this->cur >= $this->num_rows) return null;
            return $this->assoc($this->rows[$this->cur++]);
        }
        public function fetch_array(int $mode = MYSQLI_BOTH): ?array {
            if ($this->cur >= $this->num_rows) return null;
            $row = $this->rows[$this->cur++];
            if ($mode === MYSQLI_ASSOC) return $this->assoc($row);
            if ($mode === MYSQLI_NUM)  return $this->num($row);
            return $row;
        }
        public function fetch_row(): ?array { return $this->fetch_array(MYSQLI_NUM); }
        public function fetch_all(int $mode = MYSQLI_NUM): array {
            $out = [];
            while ($r = $this->fetch_array($mode)) $out[] = $r;
            return $out;
        }
        public function data_seek(int $n): bool {
            if ($n < 0 || $n >= $this->num_rows) return false;
            $this->cur = $n;
            return true;
        }
    }
}

// ── OOP class (renamed to _EqMysqli) ────────────────────────────────────────

if (!class_exists('_EqMysqli')) {
    class _EqMysqli {
        private _EqPDO $db;
        public string $connect_error = '';
        public int    $connect_errno = 0;
        public string $error         = '';
        public int    $errno         = 0;
        public        $insert_id     = 0;
        public int    $affected_rows = 0;

        public function __construct(string $h='', string $u='', string $p='', string $d='') {
            $this->db = _eq_get_pdo();
        }

        public function query(string $sql): object|bool {
            $r = $this->db->query($sql);
            $this->error        = $this->db->last_error;
            $this->insert_id    = $this->db->insert_id;
            $this->affected_rows = $this->db->affected_rows;
            return $r;
        }
        public function real_escape_string(string $s): string { return $this->db->escape($s); }
        public function close(): bool                          { return true; }
        public function select_db(string $d): bool             { return true; }
        public function set_charset(string $c): bool           { return true; }
    }
}

// ── Singleton factory ────────────────────────────────────────────────────────

if (!function_exists('_eq_get_pdo')) {
    function _eq_get_pdo(object $link = null): _EqPDO {
        static $inst = null;
        if ($link instanceof _EqPDO) return $link;
        if ($inst === null) $inst = new _EqPDO(EMAQRA_DB_PATH);
        return $inst;
    }
}

// ── Procedural _eq_* functions ───────────────────────────────────────────────

if (!function_exists('_eq_connect')) {
    function _eq_connect(string $h='', string $u='', string $p='', string $d=''): _EqPDO {
        return _eq_get_pdo();
    }
}
if (!function_exists('_eq_connect_errno'))  { function _eq_connect_errno(): int    { return 0;  } }
if (!function_exists('_eq_connect_error'))  { function _eq_connect_error(): string { return ''; } }

if (!function_exists('_eq_query')) {
    function _eq_query(object $link, string $sql): object|bool {
        return _eq_get_pdo($link)->query($sql);
    }
}
if (!function_exists('_eq_fetch_assoc')) {
    function _eq_fetch_assoc(?object $r): ?array {
        return ($r instanceof _EqResult) ? $r->fetch_assoc() : null;
    }
}
if (!function_exists('_eq_fetch_array')) {
    function _eq_fetch_array(?object $r, int $mode = MYSQLI_BOTH): ?array {
        return ($r instanceof _EqResult) ? $r->fetch_array($mode) : null;
    }
}
if (!function_exists('_eq_fetch_row')) {
    function _eq_fetch_row(?object $r): ?array {
        return ($r instanceof _EqResult) ? $r->fetch_row() : null;
    }
}
if (!function_exists('_eq_fetch_all')) {
    function _eq_fetch_all(?object $r, int $mode = MYSQLI_NUM): array {
        return ($r instanceof _EqResult) ? $r->fetch_all($mode) : [];
    }
}
if (!function_exists('_eq_num_rows')) {
    function _eq_num_rows(?object $r): int {
        return ($r instanceof _EqResult) ? $r->num_rows : 0;
    }
}
if (!function_exists('_eq_affected_rows')) {
    function _eq_affected_rows(object $link): int { return _eq_get_pdo($link)->affected_rows; }
}
if (!function_exists('_eq_insert_id')) {
    function _eq_insert_id(object $link): mixed  { return _eq_get_pdo($link)->insert_id; }
}
if (!function_exists('_eq_escape_string')) {
    function _eq_escape_string(object $link, string $s): string { return _eq_get_pdo($link)->escape($s); }
}
if (!function_exists('_eq_error')) {
    function _eq_error(object $link): string { return _eq_get_pdo($link)->last_error; }
}
if (!function_exists('_eq_errno')) {
    function _eq_errno(object $link): int { return _eq_get_pdo($link)->last_error ? 1 : 0; }
}
if (!function_exists('_eq_close'))       { function _eq_close(object $l): bool      { return true; } }
if (!function_exists('_eq_select_db'))   { function _eq_select_db(object $l, string $d): bool { return true; } }
if (!function_exists('_eq_set_charset')) { function _eq_set_charset(object $l, string $c): bool { return true; } }
if (!function_exists('_eq_data_seek')) {
    function _eq_data_seek(?object $r, int $n): bool {
        return ($r instanceof _EqResult) ? $r->data_seek($n) : false;
    }
}
if (!function_exists('_eq_free_result'))  { function _eq_free_result(?object $r): void {} }
if (!function_exists('_eq_multi_query')) {
    function _eq_multi_query(object $link, string $sql): bool {
        $db = _eq_get_pdo($link);
        foreach (array_filter(array_map('trim', explode(';', $sql))) as $part) {
            if ($part) $db->query($part . ';');
        }
        return true;
    }
}

// Constants
if (!defined('MYSQLI_ASSOC')) define('MYSQLI_ASSOC', 1);
if (!defined('MYSQLI_NUM'))   define('MYSQLI_NUM',   2);
if (!defined('MYSQLI_BOTH'))  define('MYSQLI_BOTH',  3);
