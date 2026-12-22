<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuLlm\Model\Config\Backend;

use Hryvinskyi\MegaMenuLlm\Model\Budget\BudgetAmount;
use Magento\Framework\App\Cache\TypeListInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\Config\Value;
use Magento\Framework\Data\Collection\AbstractDb;
use Magento\Framework\Exception\ValidatorException;
use Magento\Framework\Model\Context;
use Magento\Framework\Model\ResourceModel\AbstractResource;
use Magento\Framework\Registry;

/** Stores the menu's own monthly budget: nothing, or an amount the budget can read */
class MonthlyBudget extends Value
{
    /**
     * @param Context $context
     * @param Registry $registry
     * @param ScopeConfigInterface $config
     * @param TypeListInterface $cacheTypeList
     * @param BudgetAmount $amounts
     * @param AbstractResource|null $resource
     * @param AbstractDb<\Magento\Framework\DataObject>|null $resourceCollection
     * @param array<string,mixed> $data
     */
    public function __construct(
        Context $context,
        Registry $registry,
        ScopeConfigInterface $config,
        TypeListInterface $cacheTypeList,
        private readonly BudgetAmount $amounts,
        ?AbstractResource $resource = null,
        ?AbstractDb $resourceCollection = null,
        array $data = []
    ) {
        parent::__construct($context, $registry, $config, $cacheTypeList, $resource, $resourceCollection, $data);
    }

    /**
     * Refuse a text that is no amount, and store an amount without the spaces around it
     *
     * @return $this
     * @throws ValidatorException
     */
    public function beforeSave()
    {
        $typed = $this->getData('value');
        $budget = is_scalar($typed) ? trim((string)$typed) : '';
        if ($budget !== '' && $this->amounts->nanoOf($budget) === null) {
            throw new ValidatorException(__(
                'Monthly Budget: enter an amount in US dollars, such as 2 or 12.50, up to 9999999.99. Leave it empty'
                . ' to set no budget.'
            ));
        }
        $this->setValue($budget);

        return parent::beforeSave();
    }
}
