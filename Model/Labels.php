<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuLlm\Model;

/** The same single-line label policy applies in both directions. */
class Labels
{
    private const UNSAFE = '~[<>{}@\p{C}\p{Zl}\p{Zp}]|://|www\.|\b[\p{L}\d-]+\.[a-z]{2,}\b'
        . '|(?:\d[\s().+-]*){7}|\b(?:api[_ -]?key|password|token|secret)\s*[:=]'
        . '|\b(?:bearer\s+|sk[-_])[a-z0-9_-]+~iu';

    /**
     * Reject markup, control characters, contact details and credential patterns.
     *
     * @param string $label
     */
    public function safe(string $label): bool
    {
        return strlen($label) <= 480 && mb_strlen($label, 'UTF-8') <= 120
            && preg_match('/[\p{L}\p{N}]/u', $label) === 1
            && preg_match(self::UNSAFE, $label) === 0;
    }
}
