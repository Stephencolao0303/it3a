<?php
require_once __DIR__ . '/../../config/config.php';
requireRole('user');
checkSessionTimeout();

$user_id = $_SESSION['user_id'];
$fight_id = (int) ($_GET['id'] ?? $_POST['fight_id'] ?? 0);
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfCheck();

    $side = $_POST['side'] ?? '';
    $amount = (int) ($_POST['amount'] ?? 0);

    [$ok, $message] = placeBet($pdo, $user_id, $fight_id, $side, $amount);

    logActivity($pdo, $user_id, $_SESSION['user_email'], 'place_bet', $ok ? 'success' : 'failed');

    if ($ok) {
        setFlash($message);
        header('Location: my-bets.php');
        exit;
    }
}

$stmt = $pdo->prepare("SELECT * FROM fights WHERE fight_id = ?");
$stmt->execute([$fight_id]);
$fight = $stmt->fetch(PDO::FETCH_ASSOC);

$pools = $fight ? getFightPools($pdo, $fight_id) : ['meron' => 0, 'wala' => 0];
$odds = getOdds($pools);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Place Bet</title>
</head>
<body>
<?php require __DIR__ . '/nav.php'; ?>

<?php if (!$fight): ?>
    <p>Fight not found.</p>

<?php else: ?>
    <h2>Fight #<?= (int) $fight['fight_number'] ?></h2>
    <p>
        <strong>Meron (Red):</strong> <?= htmlspecialchars($fight['meron_name']) ?>
        vs
        <strong>Wala:</strong> <?= htmlspecialchars($fight['wala_name']) ?>
    </p>

    <?php if ($message !== ''): ?>
        <p><strong><?= htmlspecialchars($message) ?></strong></p>
    <?php endif; ?>

    <?php if ($fight['fight_status'] !== 'open'): ?>
        <p>Betting is closed for this fight.</p>

    <?php else: ?>
        <table border="1" cellpadding="4">
            <tr>
                <th>Side</th>
                <th>Total Bets</th>
                <th>Current payout per ₱1 bet</th>    
            </tr>
            <tr>
                <td>Meron</td>
                <td><?= money($pools['meron']) ?></td>
                <td><?= $odds['meron'] > 0 ? number_format($odds['meron'], 2) : '-' ?></td>
            </tr>
            <tr>
                <td>Wala</td>
                <td><?= money($pools['wala']) ?></td> 
                <td><?= $odds['wala'] > 0 ? number_format($odds['wala'], 2) : '-' ?></td>
            </tr>
        </table>
        <p>Payouts change as more bets come in. Final payout is set when betting closes.
           House commission: <?= (int) (COMMISSION_RATE * 100) ?>%.</p>

        <form method="POST" action="fight.php?id=<?= (int) $fight['fight_id'] ?>">
            <?= csrfField() ?>
            <input type="hidden" name="fight_id" value="<?= (int) $fight['fight_id'] ?>">

            <p>
                <label><input type="radio" name="side" value="meron" required>
                    Meron (<?= htmlspecialchars($fight['meron_name']) ?>)</label>
                <br>
                <label><input type="radio" name="side" value="wala">
                    Wala (<?= htmlspecialchars($fight['wala_name']) ?>)</label>
            </p>

            <p>
                <label>Bet amount (<?= money(MIN_BET) ?> - <?= money(MAX_BET) ?>):</label> 
                <br>
                <input type="number" name="amount" min="<?= MIN_BET ?>" max="<?= MAX_BET ?>" step="1" required>
            </p>

            <button type="submit">Place Bet</button>
            <a href="index.php">Cancel</a>
        </form>
    <?php endif; ?>
<?php endif; ?>

</body>
</html>