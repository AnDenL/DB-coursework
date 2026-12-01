<?php
$formAttr ??= '';
$isPhoto    = str_contains($field, '_path');
$required   = ($col['Null'] === 'NO' && $col['Default'] === null && !$isPhoto) ? 'required' : '';
$maxLen     = preg_match('/^varchar\((\d+)\)/i', $col['Type'], $m) ? 'maxlength="' . (int)$m[1] . '"' : '';
$bounds     = col_bounds($col['Type']);
?>

<?php if ($meta instanceof Foreign): ?>
    <?php $options = get_foreign($dbc, $meta->table, $meta->column); ?>
    <select <?= $formAttr ?> name="<?= htmlspecialchars($field) ?>" class="form-control" <?= $required ?>>
        <option value="">— Оберіть —</option>
        <?php foreach ($options as $optId => $opt): ?>
            <option value="<?= (int)$optId ?>" <?= (string)$val === (string)$optId ? 'selected' : '' ?>>
                <?= htmlspecialchars((string)$opt['label']) ?>
            </option>
        <?php endforeach; ?>
    </select>

<?php elseif (str_starts_with($col['Type'], 'enum(')): ?>
    <select <?= $formAttr ?> name="<?= htmlspecialchars($field) ?>" class="form-control" <?= $required ?>>
        <?php foreach (parse_enum($col['Type']) as $opt): ?>
            <option value="<?= htmlspecialchars($opt) ?>" <?= (string)$val === (string)$opt ? 'selected' : '' ?>>
                <?= htmlspecialchars(enum_label($opt)) ?>
            </option>
        <?php endforeach; ?>
    </select>

<?php elseif ($isPhoto): ?>
    <?php
    $maxBytes = max_upload_bytes();
    $maxMb    = round($maxBytes / 1024 / 1024, 1);
    ?>
    <div class="photo-field">
        <?php if (!empty($val)): ?>
            <img src="/<?= htmlspecialchars(ltrim((string)$val, '/')) ?>" alt="" class="photo-preview">
        <?php endif; ?>
        <div>
            <?php if ($formAttr !== ''): ?>
                <label class="btn btn-secondary" style="padding: 0.35rem 0.65rem; font-size: 0.82rem;">
                    <span>Фото</span>
                    <input <?= $formAttr ?> type="file" name="<?= htmlspecialchars($field) ?>"
                            accept="image/jpeg,image/png,image/webp,image/gif"
                            data-max-bytes="<?= $maxBytes ?>" class="js-photo-input" hidden>
                </label>
            <?php else: ?>
                <input type="file" name="<?= htmlspecialchars($field) ?>"
                        accept="image/jpeg,image/png,image/webp,image/gif"
                        data-max-bytes="<?= $maxBytes ?>"
                        class="form-control js-photo-input">
                <small style="color: var(--text-muted);">JPG, PNG, WEBP, GIF (до <?= $maxMb ?> МБ)</small>
            <?php endif; ?>
            <div class="js-file-error" style="color: var(--danger); font-size: 0.8rem; margin-top: 0.2rem; display: none;"></div>
        </div>
    </div>

<?php elseif (str_contains($col['Type'], 'text')): ?>
    <textarea <?= $formAttr ?> name="<?= htmlspecialchars($field) ?>"
              rows="<?= $formAttr !== '' ? 2 : 3 ?>"
              class="form-control" <?= $required ?>><?= htmlspecialchars((string)$val) ?></textarea>

<?php elseif ($bounds !== null): ?>
    <input <?= $formAttr ?> type="number"
           name="<?= htmlspecialchars($field) ?>"
           value="<?= htmlspecialchars((string)$val) ?>"
           min="<?= htmlspecialchars($bounds['min']) ?>"
           max="<?= htmlspecialchars($bounds['max']) ?>"
           step="<?= htmlspecialchars($bounds['step']) ?>"
           class="form-control" <?= $required ?>>

<?php else: ?>
    <input <?= $formAttr ?> type="<?= $col['Type'] === 'date' ? 'date' : 'text' ?>"
           name="<?= htmlspecialchars($field) ?>"
           value="<?= htmlspecialchars((string)$val) ?>"
           class="form-control" <?= $required ?> <?= $maxLen ?>>
<?php endif; ?>
