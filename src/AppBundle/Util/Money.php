<?php

namespace AppBundle\Util;

/**
 * Money is calculated in whole cents (integers) so there are no rounding
 * surprises, and shown as decimal strings such as "12.50".
 */
class Money
{
    public static function toCents($amount)
    {
        return (int) round(((float) $amount) * 100);
    }

    public static function format($cents)
    {
        return number_format($cents / 100, 2, '.', '');
    }
}