<?php
require_once __DIR__ . '/../../config/config.php';
requireRole('user');
checkSessionTimeout();

$flash = popFlash();

$stmt = $pdo->prepare("
    SELECT b.*, f.fight_number, f.meron_name, f.wala_name,
           f.fight_status, f.fight_winner, f.fight_win_method
    FROM bets b
    INNER JOIN fights f ON f.fight_id = b.fight_id
    WHERE b.user_id = ?
    ORDER BY b.bet_id DESC
");
$stmt->execute([$_SESSION['user_id']]);
$bets = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Summary
$totalBets = count($bets);
$wins = 0;
$losses = 0;
$pendingCount = 0;
$pendingAmount = 0;
$netTotal = 0;      // profit / loss of settled bets

foreach ($bets as $b) {
    if ($b['bet_status'] === 'pending') {
        $pendingCount++;
        $pendingAmount += (float) $b['bet_amount'];
        continue;
    }
    if ($b['bet_status'] === 'won') {
        $wins++;
    } elseif ($b['bet_status'] === 'lost') {
        $losses++;
    }
    $netTotal += (float) $b['bet_payout'] - (float) $b['bet_amount'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Bets</title>
</head>
<body>
<?php require __DIR__ . '/nav.php'; ?>

<h2>My Bets</h2>

<?php if ($flash !== ''): ?>
    <p><strong><?= htmlspecialchars($flash) ?></strong></p>
<?php endif; ?>

<h3>Summary</h3>
<table border="1" cellpadding="4">
    <tr><td>Total bets placed</td><td><?= $totalBets ?></td></tr>
    <tr><td>Won</td><td><?= $wins ?></td></tr>
    <tr><td>Lost</td><td><?= $losses ?></td></tr>
    <tr><td>Waiting for result</td><td><?= $pendingCount ?> (<?= money($pendingAmount) ?>)</td></tr>
    <tr><td><strong>Net win / loss</strong></td><td><strong><?= money($netTotal, true) ?></strong></td></tr>
</table>

<h3>All Bets</h3>
<table border="1" cellpadding="4">
    <tr>
        <th>Fight #</th>
        <th>Meron vs Wala</th>
        <th>My Pick</th>
        <th>Bet</th>
        <th>Fight Result</th>
        <th>How Won</th>
        <th>Status</th>
        <th>Payout (returned)</th>
        <th>Net</th>
    </tr>
    <?php if (!$bets): ?>
        <tr><td colspan="9">You have no bets yet.</td></tr>
    <?php endif; ?>
    <?php foreach ($bets as $b): ?>
        <?php $pending = ($b['bet_status'] === 'pending'); ?>
        <tr>
            <td><?= (int) $b['fight_number'] ?></td>
            <td><?= htmlspecialchars($b['meron_name']) ?> vs <?= htmlspecialchars($b['wala_name']) ?></td>
            <td><?= sideLabel($b['bet_side']) ?></td>
            <td><?= money($b['bet_amount']) ?></td>
            <td>
                <?= in_array($b['fight_status'], ['finished', 'cancelled'])
                    ? htmlspecialchars(resultLabel($b))
                    : 'Pending' ?>
            </td>
            <td><?= htmlspecialchars($b['fight_win_method'] ?? '-') ?></td>
            <td><?= strtoupper(htmlspecialchars($b['bet_status'])) ?></td>
            <td><?= $pending ? '-' : money($b['bet_payout']) ?></td>
            <td><?= $pending ? '-' : money((float) $b['bet_payout'] - (float) $b['bet_amount'], true) ?></td>
        </tr>
    <?php endforeach; ?>
</table>

</body>
</html>

