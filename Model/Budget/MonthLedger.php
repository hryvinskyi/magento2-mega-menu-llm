<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuLlm\Model\Budget;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Sql\ExpressionFactory;

/** The ledger in the shop's database, one row for each month */
class MonthLedger implements MonthLedgerInterface
{
    public const TABLE = 'hryvinskyi_mega_menu_llm_month';

    /**
     * @param ResourceConnection $resource
     * @param ExpressionFactory $expressions
     */
    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly ExpressionFactory $expressions
    ) {
    }

    /**
     * @inheritDoc
     */
    public function add(string $month, ?int $costNano): void
    {
        $this->resource->getConnection()->insertOnDuplicate(
            $this->resource->getTableName(self::TABLE),
            ['month' => $month, 'spent_nano' => $costNano ?? 0, 'unpriced' => $costNano === null ? 1 : 0],
            ['spent_nano' => $this->more('spent_nano'), 'unpriced' => $this->more('unpriced')]
        );
    }

    /**
     * @inheritDoc
     */
    public function of(string $month): array
    {
        $db = $this->resource->getConnection();
        $row = $db->fetchRow(
            $db->select()
                ->from($this->resource->getTableName(self::TABLE), ['spent_nano', 'unpriced'])
                ->where('month = ?', $month)
        );

        return [
            'spentNano' => $this->number($row, 'spent_nano'),
            'unpriced' => $this->number($row, 'unpriced'),
        ];
    }

    /**
     * Add the new value of a column to the one a month has
     *
     * @param string $column
     * @return \Zend_Db_Expr
     */
    private function more(string $column): \Zend_Db_Expr
    {
        return $this->expressions->create(['expression' => $column . ' + VALUES(' . $column . ')']);
    }

    /**
     * Read a count of a row, 0 for a month without one
     *
     * @param mixed $row
     * @param string $column
     * @return int
     */
    private function number(mixed $row, string $column): int
    {
        $value = is_array($row) ? $row[$column] ?? null : null;

        return is_numeric($value) ? (int)$value : 0;
    }
}
