<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuLlm\Test\Integration;

use Hryvinskyi\Clock\Api\UtcClockInterface;
use Hryvinskyi\Llm\Api\Data\Ability;
use Hryvinskyi\Llm\Api\Data\FeatureTrigger;
use Hryvinskyi\Llm\Api\Data\WritingRequestFactoryInterface;
use Hryvinskyi\Llm\Api\FeatureAvailabilityInterface;
use Hryvinskyi\Llm\Api\FeaturePresentationsInterface;
use Hryvinskyi\Llm\Api\FeatureRegistryInterface;
use Hryvinskyi\Llm\Api\FeatureSettingRepositoryInterface;
use Hryvinskyi\Llm\Api\TextWriterInterface;
use Hryvinskyi\MegaMenuApi\Api\Suggestion\AttemptReportingInterface;
use Hryvinskyi\MegaMenuApi\Api\Suggestion\ProviderPoolInterface;
use Hryvinskyi\MegaMenuLlm\Model\Amounts;
use Hryvinskyi\MegaMenuLlm\Model\Budget\MonthLedgerInterface;
use Hryvinskyi\MegaMenuLlm\Test\Unit\Fake\MonthLedgerFake;
use Magento\Framework\App\Config\FileResolver;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Locale\ConfigInterface;
use Magento\Framework\Module\Dir\Reader;
use Magento\Framework\Module\ModuleList\Loader;
use Magento\Framework\Module\ModuleListInterface;
use Magento\Framework\ObjectManager\Config\Config;
use Magento\Framework\ObjectManager\Config\Reader\Dom;
use Magento\Framework\ObjectManager\Factory\Dynamic\Developer;
use Magento\Framework\ObjectManager\ObjectManager;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

class FeatureRegistrationTest extends TestCase
{
    public function testTheBackgroundWritingFeatureOffersSuggestionsWithARealSampleAndADailyLimit(): void
    {
        $objects = $this->withBridge();
        $registry = $objects->get(FeatureRegistryInterface::class);
        self::assertInstanceOf(FeatureRegistryInterface::class, $registry);
        $feature = $registry->get('mega_menu_suggestions');
        self::assertSame(Ability::Writing, $feature->getAbility());
        self::assertGreaterThan(0, $feature->getDefaultDailyLimit());
        $presentations = Bootstrap::getObjectManager()->create(FeaturePresentationsInterface::class, [
            'features' => $registry,
        ]);
        self::assertInstanceOf(FeaturePresentationsInterface::class, $presentations);
        $presentation = $presentations->of($feature->getKey());
        self::assertSame(FeatureTrigger::Background, $presentation->getTrigger());
        $sample = json_decode($presentation->getSampleInput(), true, 16, JSON_THROW_ON_ERROR);
        self::assertIsArray($sample);
        self::assertNotEmpty($sample['titles']);
        $pool = $objects->get(ProviderPoolInterface::class);
        self::assertInstanceOf(ProviderPoolInterface::class, $pool);
        self::assertInstanceOf(AttemptReportingInterface::class, $pool->available());
    }

    /** Merge the optional module into a private container without changing the installed module list. */
    private function withBridge(): ObjectManager
    {
        $app = Bootstrap::getObjectManager();
        $loader = $app->get(Loader::class);
        $global = $app->get(Dom::class);
        self::assertInstanceOf(Loader::class, $loader);
        self::assertInstanceOf(Dom::class, $global);
        $names = array_intersect(array_keys($loader->load()), ['Hryvinskyi_Llm', 'Hryvinskyi_MegaMenuLlm']);
        $modules = $this->createStub(ModuleListInterface::class);
        $modules->method('getNames')->willReturn(array_values($names));
        $directories = $app->create(Reader::class, ['moduleList' => $modules]);
        $resolver = $app->create(FileResolver::class, ['moduleReader' => $directories]);
        $reader = $app->create(Dom::class, ['fileResolver' => $resolver]);
        self::assertInstanceOf(Dom::class, $reader);
        $config = new Config();
        $config->extend(['preferences' => $global->read('global')['preferences']]);
        $config->extend($reader->read('global'));
        $available = $this->createStub(FeatureAvailabilityInterface::class);
        $available->method('refusalFor')->willReturn(null);
        $writer = $this->createMock(TextWriterInterface::class);
        $writer->expects(self::never())->method('write');
        $shared = [
            $config->getPreference(MonthLedgerInterface::class) => new MonthLedgerFake([]),
            $config->getPreference(UtcClockInterface::class) => $app->get(UtcClockInterface::class),
            $config->getPreference(Amounts::class) => $app->get(Amounts::class),
            $config->getPreference(ConfigInterface::class) => $app->get(ConfigInterface::class),
            $config->getPreference(FeatureAvailabilityInterface::class) => $available,
            $config->getPreference(FeatureSettingRepositoryInterface::class) =>
                $this->createStub(FeatureSettingRepositoryInterface::class),
            $config->getPreference(TextWriterInterface::class) => $writer,
            $config->getPreference(WritingRequestFactoryInterface::class) =>
                $app->get(WritingRequestFactoryInterface::class),
            $config->getPreference(ScopeConfigInterface::class) => $this->createStub(ScopeConfigInterface::class),
        ];
        $factory = new Developer($config);
        $objects = new ObjectManager($factory, $config, $shared);
        $factory->setObjectManager($objects);
        return $objects;
    }
}
