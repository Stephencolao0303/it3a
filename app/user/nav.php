<?php $myBalance = getBalance($pdo, $_SESSION['user_id']); ?>
<h1>Meron / Wala Betting</h1>
<p>
    Logged in as <strong><?= htmlspecialchars($_SESSION['user_username']) ?></strong>
    | Balance: <strong><?= number_format($myBalance, 2) ?> points</strong>
</p>
<p>
    <a href="index.php">Fights</a> |
    <a href="my-bets.php">My Bets</a> |
    <a href="results.php">Results</a> |
    <a href="<?= BASE_URL ?>/app/auth/signout.php">Sign Out</a>
</p>
<hr>