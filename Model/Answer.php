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
 * @phpstan-import-type Proposal from ProviderInterface
 */
class Answer
{
    private const MAX_GROUPS = 20;

    /**
     * @param Labels $labels
     */
    public function __construct(private readonly Labels $labels)
    {
    }

    /**
     * Derive actions and local keys from the offer. An invalid answer contributes no changes.
     *
     * @param Context $offer
     * @param array<string,mixed>|null $data
     * @return list<Proposal>
     */
    public function read(array $offer, ?array $data): array
    {
        $edits = $data['edits'] ?? null;
        $panel = $data['panel'] ?? null;
        $summary = $data['summary'] ?? null;
        $groups = $data['groups'] ?? null;
        $terms = $data['terms'] ?? null;
        if ($data === null || count($data) !== 5 || !is_int($panel) || !is_string($summary)
            || !is_array($edits) || !array_is_list($edits) || count($edits) > count($offer['titles'])
            || !is_array($groups) || !array_is_list($groups) || count($groups) > self::MAX_GROUPS
            || !is_array($terms) || !array_is_list($terms)
        ) {
            throw new \UnexpectedValueException('Invalid menu answer.');
        }
        $proposals = $this->edits($offer, $edits);
        if ($groups === [] && $panel === 0 && $summary === '') {
            return $proposals;
        }
        $source = $panel > 0 ? ($offer['panels'][$panel - 1] ?? null) : null;
        if ($groups === [] || ($offer['initial'] ? $panel !== 0 : $source === null)) {
            throw new \UnexpectedValueException('Invalid menu structure.');
        }
        $proposals[] = [
            'action' => $offer['initial'] ? 'starter' : 'regroup',
            'target' => $source['key'] ?? '',
            'text' => $this->label($summary),
            'groups' => $this->groups(
                $groups,
                $source['categories'] ?? array_column($offer['categories'], 'id'),
                $offer['initial']
            ),
            'terms' => $this->terms($terms, array_column($offer['terms'] ?? [], 'id')),
        ];
        return $proposals;
    }

    /**
     * Keep the numbers of the search terms a structure answers. A number nobody offered spoils the answer.
     *
     * @param list<mixed> $terms
     * @param list<int> $offered
     * @return list<int>
     */
    private function terms(array $terms, array $offered): array
    {
        $answered = [];
        foreach ($terms as $term) {
            if (!is_int($term) || !in_array($term, $offered, true)) {
                throw new \UnexpectedValueException('Unknown search term.');
            }
            $answered[$term] = $term;
        }
        return array_values($answered);
    }

    /**
     * Resolve each title at most once, retaining its original editing permission.
     *
     * @param Context $offer
     * @param list<mixed> $edits
     * @return list<Proposal>
     */
    private function edits(array $offer, array $edits): array
    {
        $proposals = [];
        $remaining = $offer['titles'];
        foreach ($edits as $edit) {
            if (!is_array($edit) || count($edit) !== 2 || !is_int($edit['title'] ?? null) || $edit['title'] < 1) {
                throw new \UnexpectedValueException('Invalid menu edit.');
            }
            $index = $edit['title'] - 1;
            $title = $remaining[$index] ?? throw new \UnexpectedValueException('Unknown or repeated menu title.');
            unset($remaining[$index]);
            $text = $this->label($edit['text'] ?? null);
            if ($text === trim($title['text'])
                || (!$title['translate'] && mb_strlen($text, 'UTF-8') >= mb_strlen(trim($title['text']), 'UTF-8'))
            ) {
                throw new \UnexpectedValueException('The proposed text does not change or shorten the title.');
            }
            $proposals[] = [
                'action' => $title['translate'] ? 'translation' : 'title',
                'target' => $title['key'],
                'text' => $text,
                'groups' => [],
            ];
        }
        return $proposals;
    }

    /**
     * Consume each allowed category once. Only a starter can leave categories out.
     *
     * @param list<mixed> $groups
     * @param list<int> $allowed
     * @param bool $starter
     * @return list<array{title:string,categories:list<int>}>
     */
    private function groups(array $groups, array $allowed, bool $starter): array
    {
        $remaining = array_fill_keys($allowed, true);
        $result = [];
        foreach ($groups as $group) {
            if (!is_array($group) || count($group) !== 2) {
                throw new \UnexpectedValueException('Invalid menu group.');
            }
            $ids = $group['categories'] ?? null;
            if (!is_array($ids) || !array_is_list($ids) || $ids === []) {
                throw new \UnexpectedValueException('Invalid category list.');
            }
            $categories = [];
            foreach ($ids as $id) {
                if (!is_int($id) || !isset($remaining[$id])) {
                    throw new \UnexpectedValueException('Unknown or repeated category.');
                }
                unset($remaining[$id]);
                $categories[] = $id;
            }
            $result[] = ['title' => $this->label($group['title'] ?? null), 'categories' => $categories];
        }
        if (!$starter && $remaining !== []) {
            throw new \UnexpectedValueException('The proposed groups omit a panel category.');
        }
        return $result;
    }

    /**
     * Validate the complete value before trimming spaces.
     *
     * @param mixed $value
     */
    private function label(mixed $value): string
    {
        if (!is_string($value) || !$this->labels->safe($value)) {
            throw new \UnexpectedValueException('Invalid menu label.');
        }
        return trim($value);
    }
}
