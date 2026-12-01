<?php
declare(strict_types=1);

require_once 'helpers.php';

function get_foreign(PDO $dbc, string $refTable, string $labelCol): array {
    $t    = ident($refTable);
    $c    = ident($labelCol);
    $rows = $dbc->query("SELECT id, $c FROM $t ORDER BY $c")->fetchAll(PDO::FETCH_KEY_PAIR);

    $res = [];
    foreach ($rows as $id => $label) {
        $res[$id] = ['label' => $label, 'url' => "/$refTable?id=$id"];
    }
    return $res;
}

function select(string $table, string|array $pk, array $columns, array $fixedWhere = []): array {
    $dbc    = DB::get_connection();
    $pkCols = (array)$pk;

    $selectParts = [];
    foreach ($pkCols as $i => $col) {
        $selectParts[] = ident($col) . " AS `__pk_$i`";
    }

    $fks       = [];
    $sortExprs = [];
    $sortMap   = [];

    foreach ($columns as $field => $meta) {
        if ($meta instanceof Pivot) continue;
        $header = is_string($meta) ? $meta : $meta->label;

        if ($meta instanceof Subquery) {
            $selectParts[] = "({$meta->sql}) AS " . ident($field);
            $sortExprs[$field] = ($meta->table === null)
                ? ($meta->sortSql !== null ? "({$meta->sortSql})" : ident($field))
                : null;
        } else {
            $selectParts[] = ident($field);
            if ($meta instanceof Foreign) {
                $fks[$field] = get_foreign($dbc, $meta->table, $meta->column);
            }
            $sortExprs[$field] = str_contains($field, '_path') ? null : ident($field);
        }

        $sortMap[$header] = $sortExprs[$field] !== null ? $field : null;
    }

    $whereParts = [];
    $params     = [];

    if ($fixedWhere) {
        foreach ($fixedWhere as $col => $val) {
            $whereParts[]         = ident($col) . " = :fw_$col";
            $params["fw_$col"] = $val;
        }
    } else {
        if (is_string($pk) && ($_GET['id'] ?? '') !== '') {
            $whereParts[] = ident($pk) . ' = :id';
            $params['id'] = (int)$_GET['id'];
        }

        $q = trim((string)($_GET['q'] ?? ''));
        if ($q !== '') {
            $likes = [];
            $i = 0;
            foreach ($columns as $field => $meta) {
                if (is_string($meta) && !str_contains($field, '_path')) {
                    $likes[]        = ident($field) . " LIKE :q_$i";
                    $params["q_$i"] = "%$q%";
                    $i++;
                }
            }
            if ($likes) {
                $whereParts[] = '(' . implode(' OR ', $likes) . ')';
            }
        }

        foreach ($columns as $field => $meta) {
            if ($meta instanceof Foreign && ($_GET[$field] ?? '') !== '') {
                $whereParts[]       = ident($field) . " = :fk_$field";
                $params["fk_$field"] = (int)$_GET[$field];
            }
        }
    }

    $where     = $whereParts ? 'WHERE ' . implode(' AND ', $whereParts) : '';
    $sortField = (string)($_GET['sort'] ?? '');
    $sortDir   = strtoupper((string)($_GET['dir'] ?? 'ASC')) === 'DESC' ? 'DESC' : 'ASC';

    if ($sortField !== '' && !empty($sortExprs[$sortField])) {
        $orderBy = 'ORDER BY ' . $sortExprs[$sortField] . " $sortDir";
    } else {
        $orderCols = array_map(fn($c) => ident($c) . " $sortDir", $pkCols);
        $orderBy   = $orderCols ? 'ORDER BY ' . implode(', ', $orderCols) : '';
    }

    $stmt = $dbc->prepare('SELECT ' . implode(', ', $selectParts) . ' FROM ' . ident($table) . " $where $orderBy");
    $stmt->execute($params);
    $items = $stmt->fetchAll();

    $result = [];
    foreach ($columns as $field => $meta) {
        if ($meta instanceof Pivot) continue;
        $header = is_string($meta) ? $meta : $meta->label;
        $values = array_column($items, $field);

        if (isset($fks[$field])) {
            $values = array_map(fn($id) => $fks[$field][$id] ?? 'Не визначено', $values);
        } elseif ($meta instanceof Subquery && $meta->table !== null) {
            $values = array_map(function ($json) use ($meta) {
                $rows = $json ? json_decode((string)$json, true) : [];
                return array_map(fn($r) => [
                    'label' => $r['label'],
                    'url'   => "/{$meta->table}?id={$r['id']}",
                ], $rows ?: []);
            }, $values);
        }

        $result[$header] = $values;
    }

    if ($pkCols) {
        $result['__id'] = array_map(
            fn($row) => implode(':', array_map(fn($i) => (string)$row["__pk_$i"], array_keys($pkCols))),
            $items
        );
    }

    $result['__sort'] = $sortMap;
    return $result;
}

function get_scheme(string $table): array {
    return DB::get_connection()->query('DESCRIBE ' . ident($table))->fetchAll();
}

function find_one(string $table, string|array $pk, string $rawId): ?array {
    [$whereSql, $params] = pk_where($pk, $rawId);
    $stmt = DB::get_connection()->prepare('SELECT * FROM ' . ident($table) . " WHERE $whereSql");
    $stmt->execute($params);
    return $stmt->fetch() ?: null;
}

function sync_pivot(PDO $dbc, string $parentId, Pivot $meta, mixed $submitted): void {
    $del = $dbc->prepare('DELETE FROM ' . ident($meta->pivotTable) . ' WHERE ' . ident($meta->localKey) . ' = :pid');
    $del->execute(['pid' => $parentId]);

    if (!is_array($submitted)) return;

    $ins = $dbc->prepare(
        'INSERT INTO ' . ident($meta->pivotTable) .
        ' (' . ident($meta->localKey) . ', ' . ident($meta->foreignKey) . ', ' . ident($meta->extraField) . ')' .
        ' VALUES (:pid, :fid, :extra)'
    );

    foreach ($submitted as $targetId => $row) {
        if (empty($row['checked'])) continue;

        $extra = trim((string)($row['extra'] ?? ''));
        if ($extra === '') {
            throw new RuntimeException("Вкажіть «{$meta->extraLabel}» для всіх обраних позицій.");
        }

        $ins->execute([
            'pid'   => (int)$parentId,
            'fid'   => (int)$targetId,
            'extra' => $extra,
        ]);
    }
}

function save_row(string $table, string|array $pk, array $columns, array $data, ?string $rawId = null): void {
    $dbc    = DB::get_connection();
    $scheme = get_scheme($table);
    $data   = array_merge($data, handle_uploads($table));

    $values = [];
    foreach ($scheme as $col) {
        $f = $col['Field'];
        if (str_contains($col['Extra'], 'auto_increment') || !array_key_exists($f, $data)) continue;

        $raw = is_string($data[$f]) ? trim($data[$f]) : $data[$f];
        if ($raw === '' || $raw === null) {
            $values[$f] = null;
            continue;
        }

        if ($f === 'phone') {
            $norm = preg_replace('/[\s\-\(\)]+/', '', (string)$raw);
            if (!preg_match('/^\+?\d{9,15}$/', $norm)) {
                throw new RuntimeException('Некоректний номер телефону.');
            }
            $raw = $norm;
        }

        $values[$f] = $raw;
    }

    if (!empty($values['start_date']) && !empty($values['end_date']) && $values['end_date'] < $values['start_date']) {
        throw new RuntimeException('Дата завершення не може бути раніше дати початку.');
    }

    $dbc->beginTransaction();
    try {
        if ($rawId === null || $rawId === '') {
            $cols = implode(', ', array_map('ident', array_keys($values)));
            $vals = implode(', ', array_map(fn($k) => ":$k", array_keys($values)));
            $dbc->prepare('INSERT INTO ' . ident($table) . " ($cols) VALUES ($vals)")->execute($values);
            $parentId = (string)$dbc->lastInsertId();
        } else {
            [$whereSql, $pkParams] = pk_where($pk, $rawId);
            $sets = implode(', ', array_map(fn($k) => ident($k) . " = :$k", array_keys($values)));
            $dbc->prepare('UPDATE ' . ident($table) . " SET $sets WHERE $whereSql")->execute(array_merge($values, $pkParams));
            $parentId = $rawId;
        }

        foreach ($columns as $field => $meta) {
            if ($meta instanceof Pivot) {
                sync_pivot($dbc, $parentId, $meta, $data[$field] ?? null);
            }
        }

        $dbc->commit();
    } catch (Throwable $e) {
        if ($dbc->inTransaction()) $dbc->rollBack();
        if ($e instanceof PDOException && $e->getCode() === '23000') {
            throw new RuntimeException('Порушено цілісність даних або дублікат запису.');
        }
        throw $e;
    }
}

function delete_row(string $table, string|array $pk, string $rawId): void {
    [$whereSql, $params] = pk_where($pk, $rawId);
    $stmt = DB::get_connection()->prepare('DELETE FROM ' . ident($table) . " WHERE $whereSql LIMIT 1");
    $stmt->execute($params);
}
