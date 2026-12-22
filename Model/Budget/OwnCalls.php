<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuLlm\Model\Budget;

use Hryvinskyi\Llm\Api\CallListenerInterface;
use Hryvinskyi\Llm\Api\Data\CallRecordInterface;
use Hryvinskyi\MegaMenuLlm\Model\Provider;

/** Hears of every call to a model and adds up the menu's own */
class OwnCalls implements CallListenerInterface
{
    /**
     * @param MonthBudget $budget
     */
    public function __construct(private readonly MonthBudget $budget)
    {
    }

    /**
     * @inheritDoc
     */
    public function onCall(CallRecordInterface $call): void
    {
        if ($call->getFeatureKey() === Provider::FEATURE) {
            $this->budget->spend($call->getCostNano());
        }
    }
}
