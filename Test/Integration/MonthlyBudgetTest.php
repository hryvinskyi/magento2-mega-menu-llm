<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuLlm\Test\Integration;

use Hryvinskyi\Llm\Api\CallRecordFactoryInterface;
use Hryvinskyi\Llm\Api\Data\Ability;
use Hryvinskyi\Llm\Api\Data\Outcome;
use Hryvinskyi\Llm\Api\Data\PriceSource;
use Hryvinskyi\Llm\Api\Data\UsageFactoryInterface;
use Hryvinskyi\Llm\Model\Journal\CallListeners;
use Hryvinskyi\MegaMenuLlm\Model\Budget\MonthBudget;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/** The menu's own budget in the running shop: the pool of listeners, the table and the setting put together */
class MonthlyBudgetTest extends TestCase
{
    private const CENT = 10_000_000;

    #[DbIsolation(true), Config('hryvinskyi_mega_menu/suggestions/monthly_budget', '9999999.99')]
    public function testEveryFinishedCallOfTheMenuReachesTheMonthsRow(): void
    {
        $budget = $this->get(MonthBudget::class);
        $before = $budget->state();
        self::assertSame(999_999_999 * self::CENT, $before['budgetNano']);

        $this->call('mega_menu_suggestions', 3 * self::CENT);
        $this->call('mega_menu_suggestions', null);
        $this->call('mega_menu_suggestions', 4 * self::CENT);
        $this->call('another_feature', 9 * self::CENT);
        $after = $budget->state();

        self::assertSame(
            [7 * self::CENT, 1],
            [$after['spentNano'] - $before['spentNano'], $after['unpriced'] - $before['unpriced']]
        );
    }

    private function call(string $feature, ?int $cost): void
    {
        $this->get(CallListeners::class)->notify($this->get(CallRecordFactoryInterface::class)->create(
            $feature,
            Ability::Writing,
            Outcome::Answered,
            $this->get(UsageFactoryInterface::class)->create(100, 50),
            1200,
            'test_provider',
            'test-model',
            costNano: $cost,
            costSource: $cost === null ? null : PriceSource::Catalogue
        ));
    }

    /**
     * @template T of object
     * @param class-string<T> $type
     * @return T
     */
    private function get(string $type): object
    {
        $object = Bootstrap::getObjectManager()->get($type);
        self::assertInstanceOf($type, $object);

        return $object;
    }
}
