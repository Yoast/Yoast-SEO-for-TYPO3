<?php

/**
 * This file is part of the "yoast_seo" extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

declare(strict_types=1);

namespace YoastSeoForTypo3\YoastSeo\Tests\Functional\DataProviders;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use YoastSeoForTypo3\YoastSeo\DataProviders\AbstractOverviewDataProvider;
use YoastSeoForTypo3\YoastSeo\DataProviders\CornerstoneOverviewDataProvider;
use YoastSeoForTypo3\YoastSeo\DataProviders\OrphanedContentDataProvider;
use YoastSeoForTypo3\YoastSeo\DataProviders\PagesWithoutDescriptionOverviewDataProvider;
use YoastSeoForTypo3\YoastSeo\Service\Overview\Dto\DataProviderRequest;
use YoastSeoForTypo3\YoastSeo\Tests\Functional\AbstractFunctionalTestCase;
use YoastSeoForTypo3\YoastSeo\Utility\PageAccessUtility;

#[CoversClass(AbstractOverviewDataProvider::class)]
#[CoversClass(CornerstoneOverviewDataProvider::class)]
#[CoversClass(PagesWithoutDescriptionOverviewDataProvider::class)]
#[CoversClass(OrphanedContentDataProvider::class)]
class OverviewDataProviderTest extends AbstractFunctionalTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/overview_pages.csv');
        $this->setUpBackendUser(1);
        (new \ReflectionProperty(PageAccessUtility::class, 'cache'))->setValue(null, []);
    }

    #[Test]
    public function cornerstoneProviderReturnsCornerstonePagesWithinRequestedTree(): void
    {
        $provider = new CornerstoneOverviewDataProvider();
        $provider->initialize(new DataProviderRequest(1));

        self::assertEqualsCanonicalizing([2, 4], array_column($provider->process(), 'uid'));
    }

    #[Test]
    public function cornerstoneProviderReturnsTranslationsForRequestedLanguage(): void
    {
        $provider = new CornerstoneOverviewDataProvider();
        $provider->initialize(new DataProviderRequest(1, 1));

        self::assertEqualsCanonicalizing([5], array_column($provider->process(), 'uid'));
    }

    #[Test]
    public function numberOfItemsMatchesProcessedPages(): void
    {
        $provider = new CornerstoneOverviewDataProvider();
        $provider->initialize(new DataProviderRequest(1));

        self::assertSame(2, $provider->getNumberOfItems());
    }

    #[Test]
    public function withoutDescriptionProviderReturnsPagesWithEmptyOrNullDescription(): void
    {
        $provider = new PagesWithoutDescriptionOverviewDataProvider();
        $provider->initialize(new DataProviderRequest(1));

        self::assertEqualsCanonicalizing([2, 3], array_column($provider->process(), 'uid'));
    }

    #[Test]
    public function withoutDescriptionProviderReturnsTranslationsForRequestedLanguage(): void
    {
        $provider = new PagesWithoutDescriptionOverviewDataProvider();
        $provider->initialize(new DataProviderRequest(1, 1));

        self::assertEqualsCanonicalizing([5], array_column($provider->process(), 'uid'));
    }

    #[Test]
    public function orphanedProviderIgnoresTranslationReferences(): void
    {
        $provider = new OrphanedContentDataProvider();
        $provider->initialize(new DataProviderRequest(1));

        self::assertEqualsCanonicalizing([1, 3, 4, 7], array_column($provider->process(), 'uid'));
    }
}
