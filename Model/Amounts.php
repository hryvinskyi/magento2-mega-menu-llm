<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuLlm\Model;

use Magento\Framework\Locale\ResolverInterface;
use Magento\Framework\NumberFormatterFactory;

/** Writes amounts of US dollars, the currency AI Models counts in, the way the reader's locale does */
class Amounts
{
    private const CURRENCY = 'USD';
    private const NANO_PER_DOLLAR = 1_000_000_000;
    private const NANO_PER_CENT = 10_000_000;

    /** The digits after the point an amount below one cent may have. */
    private const SMALLEST = 9;

    /**
     * @param NumberFormatterFactory $formatters
     * @param ResolverInterface $reader
     */
    public function __construct(
        private readonly NumberFormatterFactory $formatters,
        private readonly ResolverInterface $reader
    ) {
    }

    /**
     * Write an amount to the cent, and one below a cent in full, so a small charge never reads as nothing
     *
     * @param int $nano In billionths of a US dollar
     * @return string
     */
    public function written(int $nano): string
    {
        $formatter = $this->formatters->create([
            'locale' => $this->reader->getLocale(),
            'style' => \NumberFormatter::CURRENCY,
        ]);
        $formatter->setTextAttribute(\NumberFormatter::CURRENCY_CODE, self::CURRENCY);
        $formatter->setAttribute(\NumberFormatter::MIN_FRACTION_DIGITS, 2);
        $formatter->setAttribute(
            \NumberFormatter::MAX_FRACTION_DIGITS,
            $nano > 0 && $nano < self::NANO_PER_CENT ? self::SMALLEST : 2
        );
        $dollars = $nano / self::NANO_PER_DOLLAR;
        $written = $formatter->formatCurrency($dollars, self::CURRENCY);

        return $written === false ? self::CURRENCY . ' ' . $dollars : $written;
    }
}
