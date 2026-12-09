<?php

/**
 * This file is part of the "yoast_seo" extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

declare(strict_types=1);

namespace YoastSeoForTypo3\YoastSeo\Tests\Unit\StructuredData;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\MockObject\MockObject;
use TYPO3\CMS\Core\Cache\Frontend\FrontendInterface;
use TYPO3\CMS\Core\Service\DependencyOrderingService;
use TYPO3\CMS\Core\TypoScript\TypoScriptService;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;
use YoastSeoForTypo3\YoastSeo\Service\Frontend\FrontendServiceInterface;
use YoastSeoForTypo3\YoastSeo\StructuredData\StructuredDataProviderManager;
use YoastSeoForTypo3\YoastSeo\Tests\Unit\StructuredData\Fixtures\ConfiguredDataProvider;

#[CoversClass(StructuredDataProviderManager::class)]
class StructuredDataProviderManagerTest extends UnitTestCase
{
    protected FrontendInterface&MockObject $pageCache;
    protected FrontendServiceInterface&MockObject $frontendService;
    protected StructuredDataProviderManager $subject;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pageCache = $this->createMock(FrontendInterface::class);
        $this->frontendService = $this->createMock(FrontendServiceInterface::class);
        $this->frontendService->method('isFrontendRequest')->willReturn(true);
        $this->frontendService->method('getPageUid')->willReturn(5);
        $this->frontendService->method('getCacheTimeout')->willReturn(3600);
        $this->frontendService->method('getCacheIdentifier')->willReturnCallback(
            static fn(string $suffix): string => 'page-5' . $suffix
        );

        $this->subject = new StructuredDataProviderManager(
            $this->pageCache,
            $this->frontendService,
            new DependencyOrderingService(),
            new TypoScriptService(),
        );
    }

    #[Test]
    #[DataProvider('orderConfigurationDataProvider')]
    public function providersAreOrderedByBeforeAndAfter(array $providers, array $expectedOrder): void
    {
        $this->pageCache->method('get')->willReturn(false);
        $this->setProviders($providers);

        self::assertSame($expectedOrder, array_keys($this->subject->getStructuredData()));
    }

    public static function orderConfigurationDataProvider(): array
    {
        return [
            'after as comma separated string' => [
                [
                    'breadcrumb' => self::provider('breadcrumb', ['after' => 'site, custom']),
                    'site' => self::provider('site'),
                    'custom' => self::provider('custom', ['after' => 'site']),
                ],
                ['site', 'custom', 'breadcrumb'],
            ],
            'before as array' => [
                [
                    'site' => self::provider('site'),
                    'custom' => self::provider('custom', ['before' => ['site']]),
                ],
                ['custom', 'site'],
            ],
        ];
    }

    #[Test]
    public function invalidOrderConfigurationThrowsException(): void
    {
        $this->setProviders(['site' => self::provider('site', ['after' => 5])]);

        $this->expectException(\UnexpectedValueException::class);
        $this->expectExceptionCode(1551014599);

        $this->subject->getStructuredData();
    }

    #[Test]
    public function invalidAndEmptyProvidersAreSkipped(): void
    {
        $this->pageCache->method('get')->willReturn(false);
        $this->setProviders([
            'missing' => ['provider' => 'Vendor\\DoesNotExist'],
            'notAProvider' => ['provider' => \stdClass::class],
            'empty' => ['provider' => ConfiguredDataProvider::class],
            'site' => self::provider('site'),
        ]);

        self::assertSame(['site'], array_keys($this->subject->getStructuredData()));
    }

    #[Test]
    public function generatedDataIsCachedWithPageTag(): void
    {
        $this->pageCache->method('get')->willReturn(false);
        $this->pageCache->expects(self::once())->method('set')->with(
            'page-5-structured-data-site',
            [['@type' => 'site']],
            ['pageId_5'],
            3600
        );
        $this->setProviders(['site' => self::provider('site')]);

        $this->subject->getStructuredData();
    }

    #[Test]
    public function cachedDataIsUsedWithoutCallingProvider(): void
    {
        $this->pageCache->method('get')->with('page-5-structured-data-site')->willReturn([['@type' => 'cached']]);
        $this->pageCache->expects(self::never())->method('set');
        // A missing provider class proves the provider is never instantiated
        $this->setProviders(['site' => ['provider' => 'Vendor\\DoesNotExist']]);

        self::assertSame(['site' => [['@type' => 'cached']]], $this->subject->getStructuredData());
    }

    #[Test]
    public function renderAddsMergedJsonLdToHeaderData(): void
    {
        $this->pageCache->method('get')->willReturn(false);
        $this->setProviders([
            'site' => self::provider('site'),
            'breadcrumb' => self::provider('breadcrumb', ['after' => 'site']),
        ]);
        $params = [];

        $this->subject->render($params, new \stdClass());

        self::assertStringEndsWith(
            '<script type="application/ld+json">[{"@type":"site"},{"@type":"breadcrumb"}]</script>',
            $params['headerData']['StructuredDataManager']
        );
    }

    #[Test]
    public function renderAddsNoScriptWithoutData(): void
    {
        $this->setProviders([]);
        $params = [];

        $this->subject->render($params, new \stdClass());

        self::assertStringNotContainsString('<script', $params['headerData']['StructuredDataManager']);
    }

    #[Test]
    public function renderDoesNothingOutsideFrontendRequests(): void
    {
        $frontendService = $this->createMock(FrontendServiceInterface::class);
        $frontendService->method('isFrontendRequest')->willReturn(false);
        $subject = new StructuredDataProviderManager(
            $this->pageCache,
            $frontendService,
            new DependencyOrderingService(),
            new TypoScriptService(),
        );
        $params = [];

        $subject->render($params, new \stdClass());

        self::assertSame([], $params);
    }

    /**
     * @param array<string, mixed> $providers Plain (non-TypoScript) provider configuration
     */
    private function setProviders(array $providers): void
    {
        $this->frontendService->method('getTyposcriptConfiguration')->willReturn([
            'structuredData.' => ['providers.' => (new TypoScriptService())->convertPlainArrayToTypoScriptArray($providers)],
        ]);
    }

    /**
     * @param array<string, mixed> $configuration
     * @return array<string, mixed>
     */
    private static function provider(string $type, array $configuration = []): array
    {
        return [
            'provider' => ConfiguredDataProvider::class,
            'data' => [['@type' => $type]],
        ] + $configuration;
    }
}
