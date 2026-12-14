
<?php

function setFlash($message)
{
    $_SESSION['flash'] = $message;
}

function popFlash()
{
    $message = $_SESSION['flash'] ?? '';
    unset($_SESSION['flash']);

    return $message;
}
