<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuLlm\Test\Unit\Fake;

use Hryvinskyi\MegaMenuLlm\Model\Budget\MonthLedgerInterface;

/** A ledger in memory */
class MonthLedgerFake implements MonthLedgerInterface
{
    /**
     * @param array<string,array{spentNano:int,unpriced:int}> $months
     */
    public function __construct(public array $months = [])
    {
    }

    /**
     * @inheritDoc
     */
    public function add(string $month, ?int $costNano): void
    {
        $now = $this->of($month);
        $this->months[$month] = [
            'spentNano' => $now['spentNano'] + ($costNano ?? 0),
            'unpriced' => $now['unpriced'] + ($costNano === null ? 1 : 0),
        ];
    }

    /**
     * @inheritDoc
     */
    public function of(string $month): array
    {
        return $this->months[$month] ?? ['spentNano' => 0, 'unpriced' => 0];
    }
}
