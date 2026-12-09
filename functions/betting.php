<?php
// Simulation settings (virtual money only)
const COMMISSION_RATE = 0.10;   // 10% of the pool is kept by the house
const MIN_BET = 10;
const MAX_BET = 5000;

const CURRENCY = '₱';   // change to 'PHP ' if you prefer text

// Format an amount as pesos. $signed = true adds a + or - sign.
function money($amount, $signed = false)
{
    $formatted = number_format(abs((float) $amount), 2);

    if ($signed) {
        $sign = ((float) $amount) < 0 ? '-' : '+';
        return $sign . CURRENCY . $formatted;
    }
    return CURRENCY . $formatted;
}


// ---------- Small helpers ----------

function csrfToken()
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrfField()
{
    return '<input type="hidden" name="csrf" value="' . csrfToken() . '">';
}

function csrfCheck()
{
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(400);
        die('Invalid request');
    }
}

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

function getBalance($pdo, $user_id)
{
    $stmt = $pdo->prepare("SELECT user_balance FROM users WHERE user_id = ?");
    $stmt->execute([$user_id]);
    return (float) $stmt->fetchColumn();
}

function sideLabel($side)
{
    return $side === 'meron' ? 'Meron' : 'Wala';
}

// Text for a finished fight result
function resultLabel($fight)
{
    if ($fight['fight_status'] === 'cancelled') {
        return 'Cancelled';
    }
    if ($fight['fight_winner'] === 'meron') {
        return 'Meron (' . $fight['meron_name'] . ')';
    }
    if ($fight['fight_winner'] === 'wala') {
        return 'Wala (' . $fight['wala_name'] . ')';
    }
    if ($fight['fight_winner'] === 'draw') {
        return 'Draw';
    }
    return '-';
}
