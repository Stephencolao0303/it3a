
<?php

function setFlash($type, $message)
{
    $_SESSION['flash'][$type] = $message;
}

function popFlash($type = null)
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }

    if ($type !== null) {
        $message = $_SESSION['flash'][$type] ?? null;
        unset($_SESSION['flash'][$type]);

        if (empty($_SESSION['flash'])) {
            unset($_SESSION['flash']);
        }

        return $message;
    }

    $messages = $_SESSION['flash'];
    unset($_SESSION['flash']);

    return $messages;
}
