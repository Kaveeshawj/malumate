<?php

namespace App\Support;

class Money
{
    public static function lkr(string|int $amount): string
    {
        $normalized = bcadd((string) $amount, '0', 2);
        [$whole, $fraction] = array_pad(explode('.', $normalized, 2), 2, '00');
        $whole = preg_replace('/\B(?=(\d{3})+(?!\d))/', ',', ltrim($whole, '+'));

        return 'Rs. '.$whole.'.'.$fraction;
    }
}
