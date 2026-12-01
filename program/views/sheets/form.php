<?php
$dbc       = DB::get_connection();
$scheme    = array_column(get_scheme($table), null, 'Field');
$backUrl   = '/' . trim($table, '/');
$record  ??= null;
$editId  ??= null;
$formError ??= null;
$preset    ??= [];
$returnUrl ??= null;
$formTitle ??= ($record ? 'Редагування запису' : 'Новий запис');
$actionUrl = $backUrl . '/save' . ($editId !== null ? '?edit=' . urlencode($editId) : '');
?>

<form method="POST" action="<?= htmlspecialchars($actionUrl) ?>" enctype="multipart/form-data" class="card">
    <div class="page-header" style="margin-bottom: 1rem;">
        <h2 class="card-title" style="margin:0;"><?= htmlspecialchars($formTitle) ?></h2>
        <?php if ($returnUrl === null): ?>
            <a href="<?= htmlspecialchars($backUrl) ?>" class="btn btn-secondary">✕ Скасувати</a>
        <?php endif; ?>
    </div>

    <?php if ($returnUrl !== null): ?>
        <input type="hidden" name="_redirect" value="<?= htmlspecialchars($returnUrl) ?>">
    <?php endif; ?>

    <?php if ($formError): ?>
        <div class="card" style="border-color: var(--danger); color: var(--danger); font-weight: 500;">
            <?= htmlspecialchars($formError) ?>
        </div>
    <?php endif; ?>

    <?php foreach ($schemaColumns as $field => $meta): ?>
        <?php if ($meta instanceof Subquery) continue; ?>

        <?php if ($meta instanceof Pivot): ?>
            <div class="form-group">
                <label class="form-label"><?= htmlspecialchars($meta->label) ?></label>
                <?php
                $pField       = $field;
                $pMeta        = $meta;
                $formAttr     = '';
                $costTargetId = '';
                include __DIR__ . '/pivot_modal.php';
                ?>
            </div>
            <?php continue; ?>
        <?php endif; ?>

        <?php
        $col = $scheme[$field] ?? null;
        if (!$col || str_contains($col['Extra'], 'auto_increment')) continue;
        ?>

        <?php if (array_key_exists($field, $preset)): ?>
            <input type="hidden" name="<?= htmlspecialchars($field) ?>" value="<?= htmlspecialchars((string)$preset[$field]) ?>">
        <?php else: ?>
            <div class="form-group">
                <label class="form-label"><?= htmlspecialchars(is_string($meta) ? $meta : $meta->label) ?></label>
                <?php
                $formAttr = '';
                $val      = $record[$field] ?? '';
                include __DIR__ . '/field.php';
                ?>
            </div>
        <?php endif; ?>
    <?php endforeach; ?>

    <button type="submit" class="btn btn-primary">Зберегти</button>
</form>
