
<?php

require_once __DIR__ . '/config/config.php';

if (isset($_SESSION['user_id']) && isset($_SESSION['user_role'])) {
    header('Location: ' . BASE_URL . '/app/' . $_SESSION['user_role'] . '/index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    csrfCheck();

    $login = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($login === '' || $password === '') {

        $error = 'Invalid login credentials';

        logActivity($pdo, null, $login, 'login', 'failed');

    } else {

        $result = loginUser($pdo, $login, $password);

        if ($result === true) {

            logActivity(
                $pdo,
                $_SESSION['user_id'],
                $_SESSION['user_email'],
                'login',
                'success'
            );

            header('Location: ' . BASE_URL . '/app/' . $_SESSION['user_role'] . '/index.php');
            exit;

        } elseif ($result === 'active_session') {

            $error = 'This account is already logged in on another device';

        } else {

            $error = 'Invalid login credentials';

            logActivity($pdo, null, $login, 'login', 'failed');
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
</head>

<body>

    <h1>User Login</h1>

    <?php if ($error): ?>
        <p style="color:red;">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </p>
    <?php endif; ?>

    <form method="POST">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>"
        >

        <label>Username or email</label>
        <input type="text" name="login" required>

        <br><br>

        <label>Password</label>
        <input type="password" name="password" required>

        <br><br>

        <button type="submit">Sign In</button>

    </form>

    <hr>

    <a href="<?= htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8') ?>/auth/google-redirect.php"
       style="display:inline-block;padding:10px 16px;background:#4285F4;color:#fff;text-decoration:none;border-radius:4px;">
        Sign in with Google
    </a>

    <?php if (($_GET['error'] ?? '') === 'oauth'): ?>
        <p style="color:red;">Google sign-in failed. Please try again.</p>
    <?php endif; ?>

</body>
</html>
