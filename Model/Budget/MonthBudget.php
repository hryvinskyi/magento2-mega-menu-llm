<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuLlm\Model\Budget;

use Hryvinskyi\Clock\Api\UtcClockInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;

/**
 * What the menu may spend on a model in a calendar month, and what it has spent
 *
 * The month is the one AI Models counts in: it begins at midnight in UTC. Calls without a known price are counted
 * apart. They are neither free nor part of what is compared with the budget.
 */
class MonthBudget
{
    private const SETTING = 'hryvinskyi_mega_menu/suggestions/monthly_budget';

    /**
     * @param ScopeConfigInterface $config
     * @param UtcClockInterface $clock
     * @param BudgetAmount $amounts
     * @param MonthLedgerInterface $ledger
     */
    public function __construct(
        private readonly ScopeConfigInterface $config,
        private readonly UtcClockInterface $clock,
        private readonly BudgetAmount $amounts,
        private readonly MonthLedgerInterface $ledger
    ) {
    }

    /**
     * Get the budget and the spending of this month
     *
     * @return array{budgetNano:int|null,spentNano:int,unpriced:int,exhausted:bool} The budget is null when none is set
     */
    public function state(): array
    {
        $stored = $this->config->getValue(self::SETTING);
        $budget = is_scalar($stored) ? $this->amounts->nanoOf(trim((string)$stored)) : null;
        $month = $this->ledger->of($this->month());

        return ['budgetNano' => $budget] + $month
            + ['exhausted' => $budget !== null && $month['spentNano'] >= $budget];
    }

    /**
     * Add a call that ended
     *
     * @param int|null $costNano In billionths of a US dollar; null for a call without a known price
     * @return void
     */
    public function spend(?int $costNano): void
    {
        $this->ledger->add($this->month(), $costNano);
    }

    /**
     * Get this month in UTC
     *
     * @return string
     */
    private function month(): string
    {
        return $this->clock->now()->format('Y-m');
    }
}
