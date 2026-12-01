<!DOCTYPE html>
<?php include 'head.php'; ?>
<body>
    <?php
    include 'menu.php';
    $dbc = DB::get_connection();

    $byExpedition = $dbc->query("SELECT * FROM v_expeditions_summary")->fetchAll();
    $byResearcher = $dbc->query("SELECT * FROM v_researchers_summary")->fetchAll();
    $byEquipment  = $dbc->query("SELECT * FROM v_equipment_summary")->fetchAll();
    ?>

    <div class="container">
        <div class="page-header">
            <h1 class="page-title">Зведена аналітика етнографічних експедицій</h1>
        </div>

        <h2 class="card-title">1. Результативність експедицій та оціночна вартість знахідок</h2>
        <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Експедиція</th>
                    <th>Регіон</th>
                    <th>Бюджет (грн)</th>
                    <th>Знайдено артефактів</th>
                    <th>Оціночна вартість знахідок (грн)</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($byExpedition as $row): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['expedition']) ?></td>
                        <td><?= htmlspecialchars($row['region'] ?? '—') ?></td>
                        <td><?= number_format((float)$row['budget'], 0, '.', ' ') ?></td>
                        <td><?= (int)$row['artifacts_count'] ?></td>
                        <td><?= number_format((float)$row['total_artifacts_value'], 0, '.', ' ') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        <br>

        <h2 class="card-title">2. Залученість наукових співробітників</h2>
        <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>ПІБ дослідника</th>
                    <th>Науковий ступінь</th>
                    <th>Кількість експедицій</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($byResearcher as $row): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['full_name']) ?></td>
                        <td><?= htmlspecialchars($row['academic_degree'] ?? '—') ?></td>
                        <td><?= (int)$row['expeditions_count'] ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        <br>

        <h2 class="card-title">3. Використання та вартість польового спорядження</h2>
        <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Найменування</th>
                    <th>Ціна за од. (грн)</th>
                    <th>Видано всього (шт.)</th>
                    <th>Сумарна вартість (грн)</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($byEquipment as $row): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['name']) ?></td>
                        <td><?= number_format((float)$row['estimated_cost'], 0, '.', ' ') ?></td>
                        <td><?= (int)$row['total_used'] ?></td>
                        <td><?= number_format((float)$row['total_cost'], 0, '.', ' ') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    </div>
    <?php include 'footer.php'; ?>
</body>
</html>
