<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuLlm\Model;

use Hryvinskyi\MegaMenuApi\Api\Suggestion\ProviderInterface;

/**
 * @phpstan-import-type Context from ProviderInterface
 */
class Offer
{
    private const TITLES = 12;
    private const PANELS = 4;
    private const PANEL_CATEGORIES = 40;
    private const STARTER_CATEGORIES = 24;
    private const TERMS = 40;
    private const CLICKED = 24;

    /**
     * @param Labels $labels
     */
    public function __construct(private readonly Labels $labels)
    {
    }

    /**
     * Select what may leave the shop, keeping local keys for interpreting the answer
     *
     * A panel must fit in full. Search terms are offered only where the answer may group categories by them.
     *
     * @param Context $context
     * @return Context
     */
    public function select(array $context): array
    {
        $catalogue = [];
        foreach ($context['categories'] as $category) {
            if ($category['id'] > 0 && $this->labels->safe($category['name'])) {
                $catalogue[$category['id']] = $category;
            }
        }
        $categories = [];
        $titles = [];
        $panels = [];
        if ($context['initial']) {
            $categories = array_slice($catalogue, 0, self::STARTER_CATEGORIES);
        } else {
            foreach ($context['titles'] as $title) {
                if ($context[$title['translate'] ? 'translate' : 'wording'] && $this->labels->safe($title['text'])) {
                    $titles[] = $title;
                    if (count($titles) === self::TITLES) {
                        break;
                    }
                }
            }
            foreach ($context['wording'] ? $context['panels'] : [] as $panel) {
                $ids = $panel['categories'];
                if (count($ids) < 2 || count($ids) > self::PANEL_CATEGORIES) {
                    continue;
                }
                $members = array_intersect_key($catalogue, array_flip($ids));
                if (count($members) !== count($ids) || count($members + $categories) > self::PANEL_CATEGORIES) {
                    continue;
                }
                $categories += $members;
                $panels[] = $panel;
                if (count($panels) === self::PANELS) {
                    break;
                }
            }
        }
        $context['categories'] = array_values($categories);
        $context['titles'] = $titles;
        $context['panels'] = $panels;
        $context['terms'] = $context['initial'] || $panels !== []
            ? $this->some($context['terms'] ?? [], 'text', self::TERMS) : [];
        $context['clicked'] = $context['initial']
            ? $this->some($context['clicked'] ?? [], 'title', self::CLICKED) : [];
        return $context;
    }

    /**
     * Get the first rows whose text may leave the shop
     *
     * @template Row of array<string,mixed>
     * @param list<Row> $rows
     * @param string $text The field that holds the text
     * @param int $most
     * @return list<Row>
     */
    private function some(array $rows, string $text, int $most): array
    {
        return array_slice(array_values(array_filter(
            $rows,
            fn (array $row): bool => is_string($row[$text] ?? null) && $this->labels->safe($row[$text])
        )), 0, $most);
    }
}
