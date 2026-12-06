<?php
/**
 * PDO shim for servers where PDO extension is not available.
 * Implements PDO + PDOStatement + PDOException using mysqli.
 * Compatible with Yii 1.x query patterns on PHP 7.x / 8.x.
 */

if (!extension_loaded('pdo') && extension_loaded('mysqli')) {

class PDOException extends RuntimeException {
    public $errorInfo = null;
}

class PDO {
    const ATTR_ERRMODE          = 3;
    const ERRMODE_SILENT        = 0;
    const ERRMODE_WARNING       = 1;
    const ERRMODE_EXCEPTION     = 2;
    const ATTR_EMULATE_PREPARES = 20;
    const ATTR_DRIVER_NAME      = 16;
    const ATTR_DEFAULT_FETCH_MODE = 19;
    const FETCH_ASSOC           = 2;
    const FETCH_NUM             = 3;
    const FETCH_BOTH            = 4;
    const FETCH_OBJ             = 5;
    const FETCH_COLUMN          = 7;
    const FETCH_CLASS           = 8;
    const PARAM_NULL            = 0;
    const PARAM_INT             = 1;
    const PARAM_STR             = 2;
    const PARAM_BOOL            = 5;
    const NULL_NATURAL          = 0;

    /** @var mysqli */
    public $mysqli;
    protected $driverName = 'mysql';

    public function __construct($dsn, $username = '', $password = '', $options = []) {
        // Parse DSN: mysql:host=127.0.0.1;dbname=mydb;port=3306
        $dsnParts = explode(':', $dsn, 2);
        $this->driverName = strtolower($dsnParts[0]);

        $parts = [];
        if (isset($dsnParts[1])) {
            foreach (explode(';', $dsnParts[1]) as $part) {
                if (strpos($part, '=') !== false) {
                    [$k, $v] = explode('=', trim($part), 2);
                    $parts[trim($k)] = trim($v);
                }
            }
        }

        $host   = $parts['host']   ?? '127.0.0.1';
        $dbname = $parts['dbname'] ?? '';
        $port   = isset($parts['port']) ? (int)$parts['port'] : 3306;

        mysqli_report(MYSQLI_REPORT_OFF);
        $this->mysqli = new mysqli($host, $username, $password, $dbname, $port);

        if ($this->mysqli->connect_errno) {
            throw new PDOException(
                "Connection failed [{$this->mysqli->connect_errno}]: " . $this->mysqli->connect_error
            );
        }
    }

    public function setAttribute($attr, $value) { return true; }

    public function getAttribute($attr) {
        if ($attr === self::ATTR_DRIVER_NAME) return $this->driverName;
        return null;
    }

    public function exec($sql) {
        $result = $this->mysqli->query($sql);
        if ($result === false) {
            throw new PDOException("[{$this->mysqli->errno}] " . $this->mysqli->error);
        }
        return $this->mysqli->affected_rows;
    }

    public function query($sql) {
        $result = $this->mysqli->query($sql);
        if ($result === false) {
            throw new PDOException("[{$this->mysqli->errno}] " . $this->mysqli->error . " SQL: $sql");
        }
        return new PDOStatement($result, $this->mysqli, null);
    }

    public function prepare($sql) {
        return new PDOStatement(null, $this->mysqli, $sql);
    }

    public function quote($value, $type = self::PARAM_STR) {
        if ($value === null) return 'NULL';
        if ($type === self::PARAM_INT) return (int)$value;
        if ($type === self::PARAM_BOOL) return $value ? '1' : '0';
        return "'" . $this->mysqli->real_escape_string((string)$value) . "'";
    }

    public function lastInsertId($name = null) {
        return (string)$this->mysqli->insert_id;
    }

    public function beginTransaction() {
        return $this->mysqli->begin_transaction();
    }

    public function commit() {
        return $this->mysqli->commit();
    }

    public function rollBack() {
        return $this->mysqli->rollback();
    }

    public function inTransaction() {
        return false; // simplification
    }

    public function errorCode() { return $this->mysqli->errno ?: '00000'; }

    public function errorInfo() {
        return [$this->mysqli->errno, $this->mysqli->errno, $this->mysqli->error];
    }

    public static function getAvailableDrivers() {
        return ['mysql', 'mysqli'];
    }
}

class PDOStatement {
    /** @var mysqli_result|bool|null */
    protected $result;
    /** @var mysqli */
    protected $mysqli;
    protected $sql;
    protected $params   = [];
    protected $fetchMode = PDO::FETCH_BOTH;
    protected $fetchArg  = null;

    public $queryString = '';

    public function __construct($result, mysqli $mysqli, $sql = null) {
        $this->result       = $result;
        $this->mysqli       = $mysqli;
        $this->sql          = $sql;
        $this->queryString  = (string)$sql;
    }

    public function setFetchMode($mode, $arg = null) {
        $this->fetchMode = $mode;
        $this->fetchArg  = $arg;
        return true;
    }

    public function bindValue($param, $value, $type = PDO::PARAM_STR) {
        $this->params[$param] = $value;
        return true;
    }

    public function bindParam($param, &$value, $type = PDO::PARAM_STR, $length = null) {
        $this->params[$param] = &$value;
        return true;
    }

    public function execute($params = null) {
        if ($params !== null) {
            foreach ($params as $k => $v) {
                $this->params[$k] = $v;
            }
        }

        $sql = $this->buildSql($this->sql, $this->params);

        $result = $this->mysqli->query($sql);
        if ($result === false) {
            $e = new PDOException("[{$this->mysqli->errno}] " . $this->mysqli->error . " SQL: $sql");
            $e->errorInfo = [$this->mysqli->errno, $this->mysqli->errno, $this->mysqli->error];
            throw $e;
        }
        $this->result = $result;
        $this->params = [];
        return true;
    }

    protected function buildSql($sql, $params) {
        if (empty($params)) return $sql;

        $keys = array_keys($params);
        $isNamed = is_string($keys[0]);

        if ($isNamed) {
            // Sort by key length desc to avoid :foo replacing :foobar
            uksort($params, function($a, $b) { return strlen($b) - strlen($a); });
            foreach ($params as $k => $v) {
                $key = (strpos($k, ':') === 0) ? $k : ":$k";
                $sql = str_replace($key, $this->escape($v), $sql);
            }
        } else {
            // Positional ? params
            foreach ($params as $v) {
                $pos = strpos($sql, '?');
                if ($pos !== false) {
                    $sql = substr($sql, 0, $pos) . $this->escape($v) . substr($sql, $pos + 1);
                }
            }
        }
        return $sql;
    }

    protected function escape($value) {
        if ($value === null) return 'NULL';
        if (is_bool($value)) return $value ? '1' : '0';
        if (is_int($value) || is_float($value)) return $value;
        return "'" . $this->mysqli->real_escape_string((string)$value) . "'";
    }

    public function fetch($mode = null, $cursorOrientation = null, $cursorOffset = 0) {
        if (!$this->result || $this->result === true) return false;
        $mode = $mode ?? $this->fetchMode;
        switch ($mode) {
            case PDO::FETCH_ASSOC:  $row = $this->result->fetch_assoc();  break;
            case PDO::FETCH_NUM:    $row = $this->result->fetch_row();     break;
            case PDO::FETCH_OBJ:    $row = $this->result->fetch_object();  break;
            default:                $row = $this->result->fetch_array(MYSQLI_BOTH); break;
        }
        return $row ?? false;
    }

    public function fetchAll($mode = null, $arg = null, $ctor = []) {
        if (!$this->result || $this->result === true) return [];
        $mode = $mode ?? $this->fetchMode;
        $arg  = $arg  ?? $this->fetchArg;
        $rows = [];

        switch ($mode) {
            case PDO::FETCH_ASSOC:
                while ($r = $this->result->fetch_assoc()) $rows[] = $r;
                break;
            case PDO::FETCH_NUM:
                while ($r = $this->result->fetch_row()) $rows[] = $r;
                break;
            case PDO::FETCH_OBJ:
                while ($r = $this->result->fetch_object()) $rows[] = $r;
                break;
            case PDO::FETCH_COLUMN:
                $col = (int)($arg ?? 0);
                while ($r = $this->result->fetch_row()) $rows[] = $r[$col] ?? null;
                break;
            default:
                while ($r = $this->result->fetch_array(MYSQLI_BOTH)) $rows[] = $r;
                break;
        }
        return $rows;
    }

    public function fetchColumn($col = 0) {
        if (!$this->result || $this->result === true) return false;
        $row = $this->result->fetch_row();
        return $row ? ($row[$col] ?? false) : false;
    }

    public function fetchObject($class = 'stdClass', $ctor = []) {
        if (!$this->result || $this->result === true) return false;
        return $this->result->fetch_object($class) ?? false;
    }

    public function rowCount() {
        if ($this->result === true || $this->result === null) {
            return $this->mysqli->affected_rows;
        }
        return $this->result ? $this->result->num_rows : 0;
    }

    public function columnCount() {
        return ($this->result && $this->result !== true) ? $this->result->field_count : 0;
    }

    public function closeCursor() {
        if ($this->result && $this->result !== true) {
            $this->result->free();
            $this->result = null;
        }
        return true;
    }

    public function errorCode() { return $this->mysqli->errno ?: '00000'; }

    public function errorInfo() {
        return [$this->mysqli->errno, $this->mysqli->errno, $this->mysqli->error];
    }

    public function getColumnMeta($column) { return false; }
    public function nextRowset()           { return false; }
}

} // end if (!extension_loaded('pdo'))
