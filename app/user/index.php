<?php
require_once __DIR__ . '/../../config/config.php';
requireRole('user');
checkSessionTimeout();

$open = $pdo->query("SELECT * FROM fights WHERE fight_status = 'open' ORDER BY fight_number")
            ->fetchAll(PDO::FETCH_ASSOC);

$closed = $pdo->query("SELECT * FROM fights WHERE fight_status = 'closed' ORDER BY fight_number")
              ->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fights</title>
</head>
<body>
<?php require __DIR__ . '/nav.php'; ?>

<h2>Open for Betting</h2>
<table border="1" cellpadding="4">
    <tr>
        <th>Fight #</th>
        <th>Meron (Red)</th>
        <th>Wala</th>
        <th>Action</th>
    </tr>
    <?php if (!$open): ?>
        <tr><td colspan="4">No fights open for betting right now.</td></tr>
    <?php endif; ?>
    <?php foreach ($open as $f): ?>
        <tr>
            <td><?= (int) $f['fight_number'] ?></td>
            <td><?= htmlspecialchars($f['meron_name']) ?></td>
            <td><?= htmlspecialchars($f['wala_name']) ?></td>
            <td><a href="fight.php?id=<?= (int) $f['fight_id'] ?>">Bet</a></td>
        </tr>
    <?php endforeach; ?>
</table>

<h2>Betting Closed (waiting for result)</h2>
<table border="1" cellpadding="4">
    <tr>
        <th>Fight #</th>
        <th>Meron (Red)</th>
        <th>Wala</th>
    </tr>
    <?php if (!$closed): ?>
        <tr><td colspan="3">None.</td></tr>
    <?php endif; ?>
    <?php foreach ($closed as $f): ?>
        <tr>
            <td><?= (int) $f['fight_number'] ?></td>
            <td><?= htmlspecialchars($f['meron_name']) ?></td>
            <td><?= htmlspecialchars($f['wala_name']) ?></td>
        </tr>
    <?php endforeach; ?>
</table>

</body>
</html>
