<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuLlm\Model\Budget;

/** Reads an amount of US dollars as it is typed: up to seven digits, then up to two after a point */
class BudgetAmount
{
    private const AMOUNT = '/\A([0-9]{1,7})(?:\.([0-9]{1,2}))?\z/';
    private const NANO_PER_CENT = 10_000_000;

    /**
     * Get the amount in billionths of a US dollar
     *
     * The digits are read one by one and never as a fraction, so a cent stays exactly a cent.
     *
     * @param string $dollars
     * @return int|null Null when the text is no amount
     */
    public function nanoOf(string $dollars): ?int
    {
        return preg_match(self::AMOUNT, $dollars, $parts) === 1
            ? (int)($parts[1] . str_pad($parts[2] ?? '', 2, '0')) * self::NANO_PER_CENT
            : null;
    }
}
