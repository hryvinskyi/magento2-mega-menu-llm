<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuLlm\Test\Unit\Fake;

use Magento\Framework\NumberFormatter;
use Magento\Framework\NumberFormatterFactory;

/** The generated factory of Magento's number formatter, without the object manager */
class NumberFormatterFactoryFake extends NumberFormatterFactory
{
    public function __construct()
    {
    }

    /**
     * @param array<string,mixed> $data
     * @return NumberFormatter
     */
    public function create(array $data = [])
    {
        return (new \ReflectionClass(NumberFormatter::class))->newInstanceArgs($data);
    }
}
