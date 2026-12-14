<?php
require_once __DIR__ . '/../../config/config.php';
requireRole('manager');
checkSessionTimeout();

$methods = ['Knockout', 'Referee Decision', 'Forfeit', 'Disqualification'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfCheck();

    $action = $_POST['action'] ?? '';
    $fight_id = (int) ($_POST['fight_id'] ?? 0);
    $email = $_SESSION['user_email'];

    if ($action === 'create') {
        $number = (int) ($_POST['fight_number'] ?? 0);
        $meron = trim($_POST['meron_name'] ?? '');
        $wala = trim($_POST['wala_name'] ?? '');

        if ($number > 0 && $meron !== '' && $wala !== '' && strlen($meron) <= 50 && strlen($wala) <= 50) {
            $pdo->prepare("INSERT INTO fights (fight_number, meron_name, wala_name) VALUES (?, ?, ?)")
                ->execute([$number, $meron, $wala]);
            logActivity($pdo, $_SESSION['user_id'], $email, 'create_fight', 'success');
            setFlash('Fight created.');
        } else {
            setFlash('Fill in all fields (names up to 50 characters).');
        }

    } elseif ($action === 'close') {
        if (closeBetting($pdo, $fight_id)) {
            logActivity($pdo, $_SESSION['user_id'], $email, 'close_betting', 'success');
            setFlash('Betting closed.');
        } else {
            setFlash('Betting is already closed.');
        }

    } elseif ($action === 'result') {
        $result = $_POST['result'] ?? '';
        $method = $_POST['method'] ?? '';

        if (in_array($result, ['meron', 'wala'], true) && !in_array($method, $methods, true)) {
            setFlash('Choose how the fight was won.');
        } else {
            [$ok, $msg] = settleFight($pdo, $fight_id, $result, $method);
            logActivity($pdo, $_SESSION['user_id'], $email, 'declare_result', $ok ? 'success' : 'failed');
            setFlash($msg);
        }
    }

    header('Location: index.php');
    exit;
}

$flash = popFlash();

$fights = $pdo->query("SELECT * FROM fights ORDER BY fight_id DESC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Fights</title>
</head>
<body>
<h1>Manage Fights</h1>
<p><a href="../auth/signout.php">Sign Out</a></p>
<hr>

<?php if ($flash !== ''): ?>
    <p><strong><?= htmlspecialchars($flash) ?></strong></p>
<?php endif; ?>

<h2>Create Fight</h2>
<form method="POST">
    <?= csrfField() ?>
    <input type="hidden" name="action" value="create">
    <p>
        Fight #: <input type="number" name="fight_number" min="1" required>
        Meron (Red): <input type="text" name="meron_name" maxlength="50" required>
        Wala: <input type="text" name="wala_name" maxlength="50" required>
        <button type="submit">Create</button>
    </p>
</form>

<h2>All Fights</h2>
<table border="1" cellpadding="4">
    <tr>
        <th>Fight #</th>
        <th>Meron vs Wala</th>
        <th>Meron Pool</th>
        <th>Wala Pool</th>
        <th>Status</th>
        <th>Actions / Result</th>
    </tr>
    <?php if (!$fights): ?>
        <tr><td colspan="6">No fights yet.</td></tr>
    <?php endif; ?>
    <?php foreach ($fights as $f): ?>
        <?php $pools = getFightPools($pdo, $f['fight_id']); ?>
        <tr>
            <td><?= (int) $f['fight_number'] ?></td>
            <td><?= htmlspecialchars($f['meron_name']) ?> vs <?= htmlspecialchars($f['wala_name']) ?></td>
            <td><?= number_format($pools['meron'], 2) ?></td>
            <td><?= number_format($pools['wala'], 2) ?></td>
            <td><?= strtoupper(htmlspecialchars($f['fight_status'])) ?></td>
            <td>
                <?php if ($f['fight_status'] === 'open'): ?>
                    <form method="POST">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="close">
                        <input type="hidden" name="fight_id" value="<?= (int) $f['fight_id'] ?>">
                        <button type="submit">Close Betting</button>
                    </form>
                <?php endif; ?>

                <?php if (in_array($f['fight_status'], ['open', 'closed'])): ?>
                    <form method="POST" onsubmit="return confirm('Save this result? This pays the bets and cannot be undone.');">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="result">
                        <input type="hidden" name="fight_id" value="<?= (int) $f['fight_id'] ?>">
                        Result:
                        <select name="result" required>
                            <option value="">--</option>
                            <option value="meron">Meron wins</option>
                            <option value="wala">Wala wins</option>
                            <option value="draw">Draw (refund)</option>
                            <option value="cancelled">Cancelled (refund)</option>
                        </select>
                        How won:
                        <select name="method">
                            <?php foreach ($methods as $m): ?>
                                <option><?= htmlspecialchars($m) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit">Save Result</button>
                    </form>
                <?php else: ?>
                    <?= htmlspecialchars(resultLabel($f)) ?> (<?= htmlspecialchars($f['fight_win_method'] ?? '-') ?>)
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
</table>

</body>
</html>
