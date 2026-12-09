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
// ---------- Pools and odds ----------

// Total amount bet on each side of a fight
function getFightPools($pdo, $fight_id)
{
    $stmt = $pdo->prepare("
        SELECT bet_side, SUM(bet_amount) AS total
        FROM bets
        WHERE fight_id = ?
        GROUP BY bet_side
    ");
    $stmt->execute([$fight_id]);

    $pools = ['meron' => 0.0, 'wala' => 0.0];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $pools[$row['bet_side']] = (float) $row['total'];
    }
    return $pools;
}
// Payout multiplier per 1 peso bet if that side wins (pari-mutuel).
// If the other side has less money, the house covers the difference,
// so a winning bet always pays at least 2 x (1 - commission) = 1.8x.
function getOdds($pools)
{
    $total = $pools['meron'] + $pools['wala'];
    $odds = ['meron' => 0, 'wala' => 0];

    foreach (['meron', 'wala'] as $side) {
        if ($pools[$side] > 0) {
            $effectiveTotal = max($total, 2 * $pools[$side]);
            $odds[$side] = $effectiveTotal * (1 - COMMISSION_RATE) / $pools[$side];
        }
    }
    return $odds;
}


// ---------- Place a bet ----------

// Returns [true|false, message]
function placeBet($pdo, $user_id, $fight_id, $side, $amount)
{
    if (!in_array($side, ['meron', 'wala'], true)) {
        return [false, 'Choose Meron or Wala.'];
    }
    if ($amount < MIN_BET || $amount > MAX_BET) {
        return [false, 'Bet must be between ' . money(MIN_BET) . ' and ' . money(MAX_BET) . '.'];
    }

    try {
        $pdo->beginTransaction();

        // Lock the fight so it cannot be closed while we place the bet
        $stmt = $pdo->prepare("SELECT fight_status FROM fights WHERE fight_id = ? FOR UPDATE");
        $stmt->execute([$fight_id]);
        $status = $stmt->fetchColumn();

        if ($status !== 'open') {
            $pdo->rollBack();
            return [false, 'This fight is not open for betting.'];
        }

        // Lock the user's wallet
        $stmt = $pdo->prepare("SELECT user_balance FROM users WHERE user_id = ? FOR UPDATE");
        $stmt->execute([$user_id]);
        $balance = (float) $stmt->fetchColumn();

        if ($balance < $amount) {
            $pdo->rollBack();
            return [false, 'Not enough balance.'];
        }

        $stmt = $pdo->prepare("SELECT bet_id FROM bets WHERE user_id = ? AND fight_id = ?");
        $stmt->execute([$user_id, $fight_id]);
        if ($stmt->fetchColumn()) {
            $pdo->rollBack();
            return [false, 'You already placed a bet on this fight.'];
        }

        $pdo->prepare("UPDATE users SET user_balance = user_balance - ? WHERE user_id = ?")
            ->execute([$amount, $user_id]);

        $pdo->prepare("INSERT INTO bets (user_id, fight_id, bet_side, bet_amount) VALUES (?, ?, ?, ?)")
            ->execute([$user_id, $fight_id, $side, $amount]);

        $pdo->commit();
        return [true, 'Bet placed on ' . sideLabel($side) . ' for ' . money($amount) . '.'];

    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('placeBet error: ' . $e->getMessage());
        return [false, 'Something went wrong. Please try again.'];
    }
}


// ---------- Close betting ----------

function closeBetting($pdo, $fight_id)
{
    $stmt = $pdo->prepare("UPDATE fights SET fight_status = 'closed' WHERE fight_id = ? AND fight_status = 'open'");
    $stmt->execute([$fight_id]);
    return $stmt->rowCount() === 1;
}


// ---------- Declare result and pay winners ----------

// $result: meron | wala | draw | cancelled
// Returns [true|false, message]
function settleFight($pdo, $fight_id, $result, $method)
{
    if (!in_array($result, ['meron', 'wala', 'draw', 'cancelled'], true)) {
        return [false, 'Invalid result.'];
    }

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("SELECT * FROM fights WHERE fight_id = ? FOR UPDATE");
        $stmt->execute([$fight_id]);
        $fight = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$fight || !in_array($fight['fight_status'], ['open', 'closed'], true)) {
            $pdo->rollBack();
            return [false, 'Fight not found or already settled.'];
        }

        $stmt = $pdo->prepare("SELECT * FROM bets WHERE fight_id = ? AND bet_status = 'pending'");
        $stmt->execute([$fight_id]);
        $bets = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $pools = ['meron' => 0.0, 'wala' => 0.0];
        foreach ($bets as $b) {
            $pools[$b['bet_side']] += (float) $b['bet_amount'];
        }
        $total = $pools['meron'] + $pools['wala'];

        // Refund everyone for draw, cancelled, or if nobody bet on the winning side
        $refundAll = ($result === 'draw' || $result === 'cancelled' || $pools[$result] <= 0);

        $updBet = $pdo->prepare("UPDATE bets SET bet_status = ?, bet_payout = ? WHERE bet_id = ?");
        $updWallet = $pdo->prepare("UPDATE users SET user_balance = user_balance + ? WHERE user_id = ?");

        foreach ($bets as $b) {
            $amount = (float) $b['bet_amount'];

            if ($refundAll) {
                $status = 'refunded';
                $payout = $amount;
            } elseif ($b['bet_side'] === $result) {
                $status = 'won';

                // House covers the other side if it has less money than the winning side
                $effectiveTotal = max($total, 2 * $pools[$result]);

                $payout = round($amount / $pools[$result] * $effectiveTotal * (1 - COMMISSION_RATE), 2);
            } else {
                $status = 'lost';
                $payout = 0;
            }

            $updBet->execute([$status, $payout, $b['bet_id']]);

            if ($payout > 0) {
                $updWallet->execute([$payout, $b['user_id']]);
            }
        }

        if ($result === 'cancelled') {
            $pdo->prepare("UPDATE fights SET fight_status = 'cancelled', fight_win_method = 'Cancelled', fight_finished_at = NOW() WHERE fight_id = ?")
                ->execute([$fight_id]);
        } else {
            if ($result === 'draw') {
                $method = 'Draw';
            }
            $pdo->prepare("UPDATE fights SET fight_status = 'finished', fight_winner = ?, fight_win_method = ?, fight_finished_at = NOW() WHERE fight_id = ?")
                ->execute([$result, $method, $fight_id]);
        }

        $pdo->commit();
        return [true, 'Result saved. Bets have been settled.'];

    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('settleFight error: ' . $e->getMessage());
        return [false, 'Something went wrong while saving the result.'];
    }
}
?>
