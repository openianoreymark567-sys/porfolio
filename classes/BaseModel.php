<?php
require_once __DIR__ . '/Database.php';

abstract class BaseModel {
    protected $db;
    protected $table;
    protected $primaryKey = 'id';
    /** Columns this model may write. Empty = allow any column that exists in the table. */
    protected $fillable = [];
    protected $hasTimestamps = true;

    private static $columnCache = [];

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /** Real column names of this model's table (cached per request). */
    protected function columns() {
        if (!isset(self::$columnCache[$this->table])) {
            $rows = $this->db->fetchAll("SHOW COLUMNS FROM `{$this->table}`");
            self::$columnCache[$this->table] = array_column($rows, 'Type', 'Field');
        }
        return self::$columnCache[$this->table];
    }

    /**
     * Drop unknown keys (prevents mass-assignment through the JSON API) and
     * turn empty strings into NULL for date/number columns so MySQL strict mode
     * does not reject them (e.g. an empty "end date" field).
     */
    protected function sanitize(array $data) {
        $columns = $this->columns();
        $clean = [];
        foreach ($data as $key => $value) {
            if (!is_string($key) || !isset($columns[$key]) || $key === $this->primaryKey) continue;
            if ($this->fillable && !in_array($key, $this->fillable, true) && !in_array($key, ['created_at', 'updated_at'], true)) continue;
            $type = strtolower($columns[$key]);
            if ($value === '' && preg_match('/^(date|datetime|timestamp|year|time|int|bigint|smallint|tinyint|decimal|float|double)/', $type)) {
                $value = null;
            }
            if (is_array($value)) $value = json_encode($value);
            $clean[$key] = $value;
        }
        return $clean;
    }

    public function findAll($orderBy = 'created_at DESC', $limit = null) {
        $sql = "SELECT * FROM {$this->table} ORDER BY {$orderBy}";
        if ($limit) $sql .= " LIMIT " . (int)$limit;
        return $this->db->fetchAll($sql);
    }

    public function findById($id) {
        return $this->db->fetch(
            "SELECT * FROM {$this->table} WHERE {$this->primaryKey} = ?",
            [$id]
        );
    }

    public function findWhere($column, $value, $orderBy = 'created_at DESC') {
        if (!isset($this->columns()[$column])) return [];
        return $this->db->fetchAll(
            "SELECT * FROM {$this->table} WHERE {$column} = ? ORDER BY {$orderBy}",
            [$value]
        );
    }

    public function create($data) {
        $columns = $this->columns();
        if ($this->hasTimestamps) {
            if (isset($columns['created_at'])) $data['created_at'] = date('Y-m-d H:i:s');
            if (isset($columns['updated_at'])) $data['updated_at'] = date('Y-m-d H:i:s');
        }
        return $this->db->insert($this->table, $this->sanitize($data));
    }

    public function updateById($id, $data) {
        if ($this->hasTimestamps && isset($this->columns()['updated_at'])) {
            $data['updated_at'] = date('Y-m-d H:i:s');
        }
        $data = $this->sanitize($data);
        if (!$data) return 0;
        return $this->db->update($this->table, $data, "{$this->primaryKey} = ?", [$id]);
    }

    public function deleteById($id) {
        return $this->db->delete($this->table, "{$this->primaryKey} = ?", [$id]);
    }

    public function countAll($where = '1', $params = []) {
        return $this->db->count($this->table, $where, $params);
    }

    public function search($column, $term) {
        if (!isset($this->columns()[$column])) return [];
        return $this->db->fetchAll(
            "SELECT * FROM {$this->table} WHERE {$column} LIKE ?",
            ["%{$term}%"]
        );
    }

    public function paginate($page = 1, $perPage = 10, $where = '1', $params = []) {
        $page = max(1, (int)$page);
        $perPage = max(1, (int)$perPage);
        $offset = ($page - 1) * $perPage;
        $total = $this->countAll($where, $params);
        $sql = "SELECT * FROM {$this->table} WHERE {$where} ORDER BY created_at DESC LIMIT {$perPage} OFFSET {$offset}";
        $data = $this->db->fetchAll($sql, $params);
        return [
            'data' => $data,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => ceil($total / $perPage)
        ];
    }
}
