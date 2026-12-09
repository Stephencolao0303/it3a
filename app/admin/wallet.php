<?php
require_once __DIR__ . '/../../config/config.php';

requireRole('admin');
checkSessionTimeout();

const WALLET_MAX_AMOUNT = 100000;   // largest single add / deduct

// ---------- Handle add / deduct ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfCheck();

    $target_id = (int) ($_POST['user_id'] ?? 0);
    $action = $_POST['action'] ?? '';
    $amount = filter_var($_POST['amount'] ?? '', FILTER_VALIDATE_FLOAT);

    if (!in_array($action, ['add', 'deduct'], true)) {
        setFlash('Invalid action.');
    } elseif ($amount === false || $amount <= 0 || $amount > WALLET_MAX_AMOUNT) {
        setFlash('Enter an amount between ' . money(0.01) . ' and ' . money(WALLET_MAX_AMOUNT) . '.');
    } else {
        $amount = round($amount, 2);

        try {
            $pdo->beginTransaction();

            // Lock the wallet row so the balance cannot change mid-update
            $stmt = $pdo->prepare("SELECT user_username, user_balance FROM users WHERE user_id = ? AND user_role = 'user' FOR UPDATE");
            $stmt->execute([$target_id]);
            $target = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$target) {
                $pdo->rollBack();
                setFlash('User not found.');
            } elseif ($action === 'deduct' && (float) $target['user_balance'] < $amount) {
                $pdo->rollBack();
                setFlash('Cannot deduct more than the current balance of ' . money($target['user_balance']) . '.');
            } else {
                $sql = $action === 'add'
                    ? "UPDATE users SET user_balance = user_balance + ? WHERE user_id = ?"
                    : "UPDATE users SET user_balance = user_balance - ? WHERE user_id = ?";
                $pdo->prepare($sql)->execute([$amount, $target_id]);

                $pdo->commit();

                logActivity(
                    $pdo,
                    $_SESSION['user_id'],
                    $_SESSION['user_email'],
                    $action === 'add' ? 'wallet_add' : 'wallet_deduct',
                    'success'
                );

                setFlash(
                    ($action === 'add' ? 'Added ' : 'Deducted ') . money($amount) .
                    ($action === 'add' ? ' to ' : ' from ') . $target['user_username'] . '.'
                );
            }
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('wallet error: ' . $e->getMessage());
            logActivity($pdo, $_SESSION['user_id'], $_SESSION['user_email'], 'wallet_update', 'failed');
            setFlash('Something went wrong. Please try again.');
        }
    }

    header('Location: wallet.php');
    exit;
}

$flash = popFlash();

// ---------- Load users ----------
$users = $pdo->query("
    SELECT user_id, user_username, user_email, user_balance
    FROM users
    WHERE user_role = 'user'
    ORDER BY user_username
")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage User Wallets</title>
</head>
<body>
<h1>Manage User Wallets</h1>
<p>
    <a href="index.php">Back to Activity Logs</a> |
    <a href="../auth/signout.php">Sign Out</a>
</p>
<hr>

<?php if ($flash !== ''): ?>
    <p><strong><?= htmlspecialchars($flash) ?></strong></p>
<?php endif; ?>

<table border="1" cellpadding="4">
    <tr>
        <th>User ID</th>
        <th>Username</th>
        <th>Email</th>
        <th>Balance</th>
        <th>Add / Deduct</th>
    </tr>

    <?php if (!$users): ?>
        <tr><td colspan="5">No users found.</td></tr>
    <?php endif; ?>

    <?php foreach ($users as $u): ?>
        <tr>
            <td><?= (int) $u['user_id'] ?></td>
            <td><?= htmlspecialchars($u['user_username']) ?></td>
            <td><?= htmlspecialchars($u['user_email']) ?></td>
            <td><?= money($u['user_balance']) ?></td>
            <td>
                <form method="POST">
                    <?= csrfField() ?>
                    <input type="hidden" name="user_id" value="<?= (int) $u['user_id'] ?>">
                    <input type="number" name="amount" min="0.01" max="<?= WALLET_MAX_AMOUNT ?>" step="0.01" required>
                    <button type="submit" name="action" value="add">Add</button>
                    <button type="submit" name="action" value="deduct"
                            onclick="return confirm('Deduct from this wallet?');">Deduct</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
</table>

</body>
</html>