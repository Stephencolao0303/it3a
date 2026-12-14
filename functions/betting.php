
<?php

// Virtual money betting configuration
const COMMISSION_RATE = 0.10;
const MIN_BET = 10;
const MAX_BET = 5000;
const CURRENCY = '₱';

// Format an amount as pesos
function money($amount, $signed = false)
{
    $formatted = number_format(abs((float) $amount), 2);

    if ($signed) {
        $sign = ((float) $amount) < 0 ? '-' : '+';
        return $sign . CURRENCY . $formatted;
    }

    return CURRENCY . $formatted;
}

// Get user wallet balance
function getBalance($pdo, $user_id)
{
    $stmt = $pdo->prepare(
        "SELECT user_balance FROM users WHERE user_id = ?"
    );
    $stmt->execute([$user_id]);

    return (float) $stmt->fetchColumn();
}

// Display Meron or Wala
function sideLabel($side)
{
    return $side === 'meron' ? 'Meron' : 'Wala';
}

// Display fight result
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

// Get total bets on each side
function getFightPools($pdo, $fight_id)
{
    $stmt = $pdo->prepare("
        SELECT bet_side, SUM(bet_amount) AS total
        FROM bets
        WHERE fight_id = ?
        AND bet_status = 'pending'
        GROUP BY bet_side
    ");

    $stmt->execute([$fight_id]);

    $pools = [
        'meron' => 0.0,
        'wala' => 0.0
    ];

    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        if (isset($pools[$row['bet_side']])) {
            $pools[$row['bet_side']] = (float) $row['total'];
        }
    }

    return $pools;
}

// Calculate estimated payout multiplier
function getOdds($pools)
{
    $total = $pools['meron'] + $pools['wala'];

    $odds = [
        'meron' => 0,
        'wala' => 0
    ];

    foreach (['meron', 'wala'] as $side) {
        if ($pools[$side] > 0) {
            $effectiveTotal = max($total, 2 * $pools[$side]);

            $odds[$side] =
                $effectiveTotal * (1 - COMMISSION_RATE) / $pools[$side];
        }
    }

    return $odds;
}

// ---------- Place a bet ----------

// Returns [success, message]
function placeBet($pdo, $user_id, $fight_id, $side, $amount)
{
    if (!in_array($side, ['meron', 'wala'], true)) {
        return [false, 'Choose Meron or Wala.'];
    }

    if ($amount < MIN_BET || $amount > MAX_BET) {
        return [
            false,
            'Bet must be between ' . money(MIN_BET) .
            ' and ' . money(MAX_BET) . '.'
        ];
    }

    try {
        $pdo->beginTransaction();

        // Lock fight
        $stmt = $pdo->prepare("
            SELECT fight_status
            FROM fights
            WHERE fight_id = ?
            FOR UPDATE
        ");

        $stmt->execute([$fight_id]);
        $status = $stmt->fetchColumn();

        if ($status !== 'open') {
            $pdo->rollBack();
            return [false, 'This fight is not open for betting.'];
        }

        // Lock user wallet
        $stmt = $pdo->prepare("
            SELECT user_balance
            FROM users
            WHERE user_id = ?
            FOR UPDATE
        ");

        $stmt->execute([$user_id]);
        $balance = $stmt->fetchColumn();

        if ($balance === false) {
            $pdo->rollBack();
            return [false, 'User account not found.'];
        }

        $balance = (float) $balance;

        if ($balance < $amount) {
            $pdo->rollBack();
            return [false, 'Not enough balance.'];
        }

        // Check if user already bet on this fight
        $stmt = $pdo->prepare("
            SELECT bet_id
            FROM bets
            WHERE user_id = ? AND fight_id = ?
        ");

        $stmt->execute([$user_id, $fight_id]);

        if ($stmt->fetchColumn()) {
            $pdo->rollBack();
            return [false, 'You already placed a bet on this fight.'];
        }

        // Deduct wallet balance
        $stmt = $pdo->prepare("
            UPDATE users
            SET user_balance = user_balance - ?
            WHERE user_id = ?
        ");

        $stmt->execute([$amount, $user_id]);

        // Insert bet
        $stmt = $pdo->prepare("
            INSERT INTO bets
                (user_id, fight_id, bet_side, bet_amount)
            VALUES (?, ?, ?, ?)
        ");

        $stmt->execute([
            $user_id,
            $fight_id,
            $side,
            $amount
        ]);

        $pdo->commit();

        return [
            true,
            'Bet placed on ' . sideLabel($side) .
            ' for ' . money($amount) . '.'
        ];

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
    $stmt = $pdo->prepare("
        UPDATE fights
        SET fight_status = 'closed'
        WHERE fight_id = ?
        AND fight_status = 'open'
    ");

    $stmt->execute([$fight_id]);

    return $stmt->rowCount() === 1;
}

// ---------- Declare result and pay winners ----------

// Results: meron, wala, draw, cancelled
// Returns [success, message]

function settleFight($pdo, $fight_id, $result, $method)
{
    if (!in_array($result, ['meron', 'wala', 'draw', 'cancelled'], true)) {
        return [false, 'Invalid result.'];
    }

    try {
        $pdo->beginTransaction();

        // Lock fight
        $stmt = $pdo->prepare("
            SELECT *
            FROM fights
            WHERE fight_id = ?
            FOR UPDATE
        ");

        $stmt->execute([$fight_id]);
        $fight = $stmt->fetch(PDO::FETCH_ASSOC);

        if (
            !$fight ||
            !in_array($fight['fight_status'], ['open', 'closed'], true)
        ) {
            $pdo->rollBack();
            return [false, 'Fight not found or already settled.'];
        }

        // Get pending bets
        $stmt = $pdo->prepare("
            SELECT *
            FROM bets
            WHERE fight_id = ?
            AND bet_status = 'pending'
        ");

        $stmt->execute([$fight_id]);
        $bets = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Calculate pools
        $pools = [
            'meron' => 0.0,
            'wala' => 0.0
        ];

        foreach ($bets as $b) {
            $pools[$b['bet_side']] += (float) $b['bet_amount'];
        }

        $total = $pools['meron'] + $pools['wala'];

        // Refund everyone for draws, cancellations,
        // or when nobody bet on the winning side.
        $refundAll = (
            $result === 'draw' ||
            $result === 'cancelled' ||
            ($result !== 'draw' && $result !== 'cancelled' && $pools[$result] <= 0)
        );

        $updBet = $pdo->prepare("
            UPDATE bets
            SET bet_status = ?, bet_payout = ?
            WHERE bet_id = ?
        ");

        $updWallet = $pdo->prepare("
            UPDATE users
            SET user_balance = user_balance + ?
            WHERE user_id = ?
        ");

        foreach ($bets as $b) {
            $amount = (float) $b['bet_amount'];

            if ($refundAll) {
                $status = 'refunded';
                $payout = $amount;

            } elseif ($b['bet_side'] === $result) {
                $status = 'won';

                $effectiveTotal = max(
                    $total,
                    2 * $pools[$result]
                );

                $payout = round(
                    ($amount / $pools[$result]) *
                    $effectiveTotal *
                    (1 - COMMISSION_RATE),
                    2
                );

            } else {
                $status = 'lost';
                $payout = 0;
            }

            // Update bet
            $updBet->execute([
                $status,
                $payout,
                $b['bet_id']
            ]);

            // Return winnings or refund to wallet
            if ($payout > 0) {
                $updWallet->execute([
                    $payout,
                    $b['user_id']
                ]);
            }
        }

        // Update fight result
        if ($result === 'cancelled') {
            $stmt = $pdo->prepare("
                UPDATE fights
                SET fight_status = 'cancelled',
                    fight_win_method = 'Cancelled',
                    fight_finished_at = NOW()
                WHERE fight_id = ?
            ");

            $stmt->execute([$fight_id]);

        } else {
            if ($result === 'draw') {
                $method = 'Draw';
            }

            $stmt = $pdo->prepare("
                UPDATE fights
                SET fight_status = 'finished',
                    fight_winner = ?,
                    fight_win_method = ?,
                    fight_finished_at = NOW()
                WHERE fight_id = ?
            ");

            $stmt->execute([
                $result,
                $method,
                $fight_id
            ]);
        }

        $pdo->commit();

        return [true, 'Result saved. Bets have been settled.'];

    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        error_log('settleFight error: ' . $e->getMessage());

        return [
            false,
            'Something went wrong while saving the result.'
        ];
    }
}
