<?php
require_once __DIR__ . '/../../config/config.php';
requireRole('user');
checkSessionTimeout();

$fights = $pdo->query("
    SELECT * FROM fights
    WHERE fight_status IN ('finished','cancelled')
    ORDER BY fight_id DESC
")->fetchAll(PDO::FETCH_ASSOC);

// Win / loss record of every entry
$records = $pdo->query("
    SELECT name,
           COUNT(*) AS total,
           SUM(w) AS wins,
           SUM(l) AS losses,
           SUM(d) AS draws
    FROM (
        SELECT meron_name AS name,
               (fight_winner = 'meron') AS w,
               (fight_winner = 'wala') AS l,
               (fight_winner = 'draw') AS d
        FROM fights WHERE fight_status = 'finished'
        UNION ALL
        SELECT wala_name AS name,
               (fight_winner = 'wala') AS w,
               (fight_winner = 'meron') AS l,
               (fight_winner = 'draw') AS d
        FROM fights WHERE fight_status = 'finished'
    ) t
    GROUP BY name
    ORDER BY wins DESC, name
")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Results</title>
</head>
<body>
<?php require __DIR__ . '/nav.php'; ?>

<h2>Fight Results</h2>
<table border="1" cellpadding="4">
    <tr>
        <th>Fight #</th>
        <th>Meron (Red)</th>
        <th>Wala</th>
        <th>Winner</th>
        <th>How Won</th>
        <th>Finished</th>
    </tr>
    <?php if (!$fights): ?>
        <tr><td colspan="6">No results yet.</td></tr>
    <?php endif; ?>
    <?php foreach ($fights as $f): ?>
        <tr>
            <td><?= (int) $f['fight_number'] ?></td>
            <td><?= htmlspecialchars($f['meron_name']) ?></td>
            <td><?= htmlspecialchars($f['wala_name']) ?></td>
            <td><?= htmlspecialchars(resultLabel($f)) ?></td>
            <td><?= htmlspecialchars($f['fight_win_method'] ?? '-') ?></td>
            <td><?= htmlspecialchars($f['fight_finished_at'] ?? '-') ?></td>
        </tr>
    <?php endforeach; ?>
</table>

<h2>Entry Records</h2>
<table border="1" cellpadding="4">
    <tr>
        <th>Entry</th>
        <th>Fights</th>
        <th>Wins</th>
        <th>Losses</th>
        <th>Draws</th>
    </tr>
    <?php if (!$records): ?>
        <tr><td colspan="5">No records yet.</td></tr>
    <?php endif; ?>
    <?php foreach ($records as $r): ?>
        <tr>
            <td><?= htmlspecialchars($r['name']) ?></td>
            <td><?= (int) $r['total'] ?></td>
            <td><?= (int) $r['wins'] ?></td>
            <td><?= (int) $r['losses'] ?></td>
            <td><?= (int) $r['draws'] ?></td>
        </tr>
    <?php endforeach; ?>
</table>

</body>
</html> 