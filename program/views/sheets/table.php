<?php
$actionBase = rtrim((string)($tableBasePath ?? $basePath), '/');
$actionBase = preg_replace('#/save$#', '', $actionBase) ?: '/';
$canWrite   = DB::can_write();
$editIdStr  = isset($editId) ? trim((string)$editId) : '';
$isEditing  = $canWrite && $editIdStr !== '' && isset($record) && $record !== null;

$headerToField  = [];
$pivotsByTarget = [];
if (isset($schemaColumns)) {
    foreach ($schemaColumns as $f => $m) {
        if ($m instanceof Pivot) {
            $pivotsByTarget[$m->targetTable] = [$f, $m];
        } else {
            $headerToField[is_string($m) ? $m : $m->label] = [$f, $m];
        }
    }
}
$schemeMap = $isEditing ? array_column(get_scheme($table), null, 'Field') : [];
?>

<?php if ($isEditing): ?>
    <form id="inline-edit" method="POST"
            action="<?= htmlspecialchars($actionBase) ?>/save?edit=<?= urlencode($editIdStr) ?>"
            enctype="multipart/form-data"></form>
<?php endif; ?>

<div class="table-wrap">
<table class="table">
    <thead>
        <tr>
            <?php foreach ($headers as $colName) {
                include 'column_head.php';
            } ?>
            <?php if (isset($result['__id']) && $canWrite): ?>
                <th>Дії</th>
            <?php endif; ?>
        </tr>
    </thead>
    <tbody>
        <?php for ($i = 0; $i < $rowCount; $i++): ?>
            <?php
            $rowId       = isset($result['__id']) ? (string)$result['__id'][$i] : '';
            $editThisRow = $isEditing && (string)$editId === $rowId;
            ?>
            <tr style="<?= $editThisRow ? 'background-color: #dbeafe;' : '' ?>">
                <?php foreach ($headers as $colName): ?>
                    <?php if (!$editThisRow): ?>
                        <?php include 'block.php'; ?>
                    <?php else: ?>
                    <?php
                        [$field, $meta] = $headerToField[$colName] ?? [null, null];
                        $col = $field ? ($schemeMap[$field] ?? null) : null;
                        ?>
                        <td>
                            <?php if ($meta instanceof Subquery && $meta->table !== null && isset($pivotsByTarget[$meta->table])): ?>
                                <?php
                                [$pField, $pMeta] = $pivotsByTarget[$meta->table];
                                $formAttr         = 'form="inline-edit"';
                                $costTargetId     = $pMeta->costColumn ? 'inline-subquery-cost' : '';
                                include __DIR__ . '/pivot_modal.php';
                                ?>

                            <?php elseif (!$col || $meta instanceof Subquery): ?>
                                <?php $cellVal = $result[$colName][$i] ?? '—'; ?>
                                <span <?= $field === 'equipment_cost' ? 'id="inline-subquery-cost"' : '' ?> style="color:var(--text-muted); font-weight:500;">
                                    <?= is_string($cellVal) ? htmlspecialchars($cellVal) : '—' ?>
                                </span>

                            <?php else: ?>
                                <?php
                                $formAttr = 'form="inline-edit"';
                                $val      = $record[$field] ?? '';
                                include __DIR__ . '/field.php';
                                ?>
                            <?php endif; ?>
                        </td>
                    <?php endif; ?>
                <?php endforeach; ?>

                <?php if (isset($result['__id']) && $canWrite): ?>
                    <td style="white-space: nowrap;">
                        <?php if ($editThisRow): ?>
                            <button form="inline-edit" type="submit" class="btn btn-primary" style="padding:0.35rem 0.7rem;">Зберегти</button>
                            <a href="<?= htmlspecialchars($actionBase) ?>" class="btn btn-secondary" style="padding:0.35rem 0.7rem;">✕</a>
                        <?php else: ?>
                            <a href="<?= htmlspecialchars($actionBase) ?>?edit=<?= urlencode($rowId) ?>" class="btn btn-secondary">Редагувати</a>
                            <form method="POST" action="<?= htmlspecialchars($actionBase) ?>/delete?id=<?= urlencode($rowId) ?>" style="display:inline;"
                                    onsubmit="return confirm('Видалити цей запис?');">
                                <?php if (!empty($returnUrl)): ?>
                                    <input type="hidden" name="_redirect" value="<?= htmlspecialchars($returnUrl) ?>">
                                <?php endif; ?>
                                <button type="submit" class="btn btn-danger">Видалити</button>
                            </form>
                        <?php endif; ?>
                    </td>
                <?php endif; ?>
            </tr>
        <?php endfor; ?>
    </tbody>
</table>
</div>
