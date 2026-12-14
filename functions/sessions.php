
<?php

// Start user session
function startUserSession($pdo)
{
    if (!isset($_SESSION['user_id'])) {
        return false;
    }

    $user_id = $_SESSION['user_id'];

    $stmt = $pdo->prepare("
        INSERT INTO user_sessions(
            user_id,
            session_start
        )
        VALUES (
            :user_id,
            NOW()
        )
    ");

    $stmt->execute([
        'user_id' => $user_id
    ]);

    $_SESSION['session_id'] = $pdo->lastInsertId();

    return $_SESSION['session_id'];
}


// End user session
function endUserSession($pdo)
{
    if (!isset($_SESSION['session_id'])) {
        return false;
    }

    $session_id = $_SESSION['session_id'];

    $stmt = $pdo->prepare("
        UPDATE user_sessions
        SET
            session_end = NOW(),
            session_duration = TIMESTAMPDIFF(
                SECOND,
                session_start,
                NOW()
            )
        WHERE session_id = :session_id
          AND session_end IS NULL
    ");

    return $stmt->execute([
        'session_id' => $session_id
    ]);
}


// Check session timeout
function checkSessionTimeout()
{
    global $pdo;

    $timeout = 1800; // 30 minutes

    if (isset($_SESSION['last_activity'])) {

        $inactive = time() - $_SESSION['last_activity'];

        if ($inactive >= $timeout) {

            if (isset($_SESSION['user_id'])) {

                logActivity(
                    $pdo,
                    $_SESSION['user_id'],
                    $_SESSION['user_email'] ?? null,
                    'logout-session-timeout',
                    'success'
                );

                endUserSession($pdo);
            }

            session_unset();
            session_destroy();

            header('Location: ' . BASE_URL . '/index.php?timeout=1');
            exit;
        }
    }

    $_SESSION['last_activity'] = time();
}

?>
