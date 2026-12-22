<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuLlm\Test\Unit\Budget;

use Hryvinskyi\Clock\Api\UtcClockInterface;
use Hryvinskyi\Llm\Api\Data\CallRecordInterface;
use Hryvinskyi\MegaMenuLlm\Model\Budget\BudgetAmount;
use Hryvinskyi\MegaMenuLlm\Model\Budget\MonthBudget;
use Hryvinskyi\MegaMenuLlm\Model\Budget\OwnCalls;
use Hryvinskyi\MegaMenuLlm\Test\Unit\Fake\MonthLedgerFake;
use Magento\Framework\App\Config\ScopeConfigInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class MonthBudgetTest extends TestCase
{
    private const CENT = 10_000_000;

    /** @return iterable<string,array{string|null,int,bool}> */
    public static function months(): iterable
    {
        yield 'no budget limits nothing' => ['', 900 * self::CENT, false];
        yield 'a budget nobody has set' => [null, 900 * self::CENT, false];
        yield 'a cent is left' => ['2', 199 * self::CENT, false];
        yield 'all of it is spent' => ['2.00', 200 * self::CENT, true];
        yield 'nothing may be spent' => ['0', 0, true];
        yield 'a stored text that is no amount' => ['two', 900 * self::CENT, false];
    }

    #[DataProvider('months')]
    public function testNothingMoreIsAskedOnceTheMonthsBudgetIsSpent(?string $stored, int $spent, bool $over): void
    {
        $ledger = new MonthLedgerFake(['2026-12' => ['spentNano' => $spent, 'unpriced' => 0]]);

        self::assertSame($over, $this->budget($ledger, $stored)->state()['exhausted']);
    }

    /** @return iterable<string,array{string,int|null}> */
    public static function amounts(): iterable
    {
        yield 'whole dollars' => ['5', 500 * self::CENT];
        yield 'dollars and tenths' => ['12.5', 1250 * self::CENT];
        yield 'the largest amount' => ['9999999.99', 999_999_999 * self::CENT];
        yield 'one digit too many' => ['10000000', null];
        yield 'a part of a cent' => ['1.005', null];
        yield 'less than nothing' => ['-1', null];
        yield 'words' => ['five', null];
    }

    #[DataProvider('amounts')]
    public function testABudgetIsReadToTheCentAndAnythingElseIsNone(string $typed, ?int $nano): void
    {
        self::assertSame($nano, (new BudgetAmount())->nanoOf($typed));
    }

    public function testOnlyTheMenusOwnCallsAreAddedUpAndACallWithoutAPriceIsCountedAsSuch(): void
    {
        $ledger = new MonthLedgerFake(['2026-11' => ['spentNano' => 7, 'unpriced' => 0]]);
        $calls = new OwnCalls($this->budget($ledger, ''));

        foreach ([['mega_menu_suggestions', 30], ['another_feature', 500], ['mega_menu_suggestions', null],
            ['mega_menu_suggestions', 12]] as [$feature, $cost]) {
            $calls->onCall($this->call($feature, $cost));
        }

        self::assertSame(
            ['2026-11' => ['spentNano' => 7, 'unpriced' => 0], '2026-12' => ['spentNano' => 42, 'unpriced' => 1]],
            $ledger->months
        );
    }

    private function call(string $feature, ?int $cost): CallRecordInterface
    {
        $call = $this->createStub(CallRecordInterface::class);
        $call->method('getFeatureKey')->willReturn($feature);
        $call->method('getCostNano')->willReturn($cost);

        return $call;
    }

    /** The budget at the first second of December in UTC */
    private function budget(MonthLedgerFake $ledger, ?string $stored): MonthBudget
    {
        $clock = $this->createStub(UtcClockInterface::class);
        $clock->method('now')->willReturn(new \DateTimeImmutable('2026-12-01 00:00:00', new \DateTimeZone('UTC')));
        $config = $this->createStub(ScopeConfigInterface::class);
        $config->method('getValue')->willReturnCallback(static fn (string $path): ?string =>
            $path === 'hryvinskyi_mega_menu/suggestions/monthly_budget' ? $stored : 'another setting');

        return new MonthBudget($config, $clock, new BudgetAmount(), $ledger);
    }
}
