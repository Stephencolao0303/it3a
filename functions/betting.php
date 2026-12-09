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


