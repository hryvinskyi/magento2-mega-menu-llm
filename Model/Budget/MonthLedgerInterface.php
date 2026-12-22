<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuLlm\Model\Budget;

/** Adds up what the menu's own calls to a model cost, by calendar month in UTC */
interface MonthLedgerInterface
{
    /**
     * Add one call to its month
     *
     * @param string $month Such as `2026-12`
     * @param int|null $costNano In billionths of a US dollar; null for a call without a known price
     * @return void
     */
    public function add(string $month, ?int $costNano): void;

    /**
     * Get what the calls of a month cost
     *
     * @param string $month Such as `2026-12`
     * @return array{spentNano:int,unpriced:int} The known cost, and how many calls had no known price
     */
    public function of(string $month): array;
}
