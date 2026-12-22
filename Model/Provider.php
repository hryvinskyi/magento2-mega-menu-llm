<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuLlm\Model;

use Hryvinskyi\Llm\Api\FeatureAvailabilityInterface;
use Hryvinskyi\Llm\Api\FeatureSettingRepositoryInterface;
use Hryvinskyi\Llm\Api\TextWriterInterface;
use Hryvinskyi\MegaMenuApi\Api\Suggestion\AttemptReportingInterface;
use Hryvinskyi\MegaMenuApi\Api\Suggestion\ProviderInterface;
use Hryvinskyi\MegaMenuLlm\Model\Budget\MonthBudget;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Locale\ConfigInterface;

class Provider implements ProviderInterface, AttemptReportingInterface
{
    /** The name AI Models knows the menu's requests by */
    public const FEATURE = 'mega_menu_suggestions';
    private const SETTINGS = 'hryvinskyi_mega_menu/suggestions/';

    /** @var bool */
    private bool $attempted = false;

    /**
     * @param ScopeConfigInterface $config
     * @param ConfigInterface $locales
     * @param FeatureAvailabilityInterface $availability
     * @param FeatureSettingRepositoryInterface $settings
     * @param TextWriterInterface $writer
     * @param Offer $offer
     * @param MenuRequest $requests
     * @param Answer $answer
     * @param MonthBudget $budget
     * @param Amounts $amounts
     */
    public function __construct(
        private readonly ScopeConfigInterface $config,
        private readonly ConfigInterface $locales,
        private readonly FeatureAvailabilityInterface $availability,
        private readonly FeatureSettingRepositoryInterface $settings,
        private readonly TextWriterInterface $writer,
        private readonly Offer $offer,
        private readonly MenuRequest $requests,
        private readonly Answer $answer,
        private readonly MonthBudget $budget,
        private readonly Amounts $amounts
    ) {
    }

    /**
     * @inheritDoc
     */
    public function status(): array
    {
        if ($this->availability->refusalFor(self::FEATURE) !== null) {
            return ['available' => false, 'model' => '', 'budget' => '', 'spent' => ''];
        }

        $month = $this->budget->state();
        $budget = $month['budgetNano'];
        $status = [
            'available' => true,
            'model' => $this->settings->get(self::FEATURE)->getModel() ?? '',
            'budget' => $budget === null ? '' : $this->amounts->written($budget),
            'spent' => $this->amounts->written($month['spentNano']),
            'exhausted' => $month['exhausted'],
            'unpriced' => $month['unpriced'],
        ];

        return $budget === null ? $status
            : $status + ['share' => $month['exhausted'] ? 1.0 : $month['spentNano'] / $budget];
    }

    /**
     * @inheritDoc
     */
    public function attempted(): bool
    {
        return $this->attempted;
    }

    /**
     * @inheritDoc
     */
    public function propose(array $context): array
    {
        $this->attempted = false;
        if (!$this->config->isSetFlag(self::SETTINGS . 'ai')
            || !in_array($this->config->getValue(self::SETTINGS . 'look'), ['nightly', 'asked'], true)
            || !in_array($context['locale'], $this->locales->getAllowedLocales(), true)
            || $this->budget->state()['exhausted']
        ) {
            return [];
        }
        $offer = $this->offer->select($context);
        if ($offer['categories'] === [] && $offer['titles'] === []) {
            return [];
        }
        if ($this->availability->refusalFor(self::FEATURE) !== null) {
            throw new \RuntimeException('Menu suggestions are unavailable.');
        }

        $result = $this->writer->write(self::FEATURE, $this->requests->build($offer));
        $this->attempted = $result->getUsage()->getRequests() > 0;
        if (!$result->getOutcome()->isAnswered()) {
            throw new \RuntimeException('Menu suggestions could not be generated.');
        }
        return $this->answer->read($offer, $result->getData());
    }
}
