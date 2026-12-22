<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuLlm\Model;

use Hryvinskyi\Llm\Api\FeatureSampleInterface;

class Sample implements FeatureSampleInterface
{
    /**
     * @param MenuRequest $requests
     * @param Offer $offer
     */
    public function __construct(private readonly MenuRequest $requests, private readonly Offer $offer)
    {
    }

    /**
     * @inheritDoc
     */
    public function sampleInput(): string
    {
        return $this->requests->build($this->offer->select([
            'locale' => 'en_US',
            'initial' => false,
            'translate' => true,
            'wording' => true,
            'titles' => [
                ['key' => 'new', 'text' => 'New arrivals this month', 'translate' => false, 'clicks' => 28],
                ['key' => 'sale', 'text' => 'Wyprzedaż', 'translate' => true, 'clicks' => 14,
                    'language' => 'pl_PL', 'shown' => true],
            ],
            'categories' => [
                ['id' => 4, 'name' => 'Travel bags', 'products' => 7, 'searches' => 12],
                ['id' => 5, 'name' => 'Briefcases', 'products' => 9, 'searches' => 4],
            ],
            'panels' => [['key' => 'bags', 'categories' => [4, 5]]],
            'terms' => [['id' => 1, 'text' => 'work bag', 'searches' => 31, 'named' => false]],
        ]))->getInput();
    }
}
