<?php

/**
 * This file is part of the "yoast_seo" extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

declare(strict_types=1);

namespace YoastSeoForTypo3\YoastSeo\Tests\Functional\Record;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Database\ConnectionPool;
use YoastSeoForTypo3\YoastSeo\EventListener\TableDefinitionsListener;
use YoastSeoForTypo3\YoastSeo\EventListener\TcaBuiltListener;
use YoastSeoForTypo3\YoastSeo\Record\Builder\SchemaBuilder;
use YoastSeoForTypo3\YoastSeo\Record\Builder\TcaBuilder;
use YoastSeoForTypo3\YoastSeo\Record\RecordRegistry;
use YoastSeoForTypo3\YoastSeo\Tests\Functional\AbstractFunctionalTestCase;

#[CoversClass(TcaBuilder::class)]
#[CoversClass(SchemaBuilder::class)]
#[CoversClass(TcaBuiltListener::class)]
#[CoversClass(TableDefinitionsListener::class)]
#[CoversClass(RecordRegistry::class)]
class RecordRegistrationTest extends AbstractFunctionalTestCase
{
    private const TABLE = 'tx_testrecords_item';

    private const SEO_FIELDS = [
        'seo_title',
        'no_index',
        'no_follow',
        'canonical_link',
        'og_title',
        'og_description',
        'og_image',
        'twitter_title',
        'twitter_description',
        'twitter_image',
        'twitter_card',
        'tx_yoastseo_focuskeyword',
        'tx_yoastseo_cornerstone',
        'tx_yoastseo_score_readability',
        'tx_yoastseo_score_seo',
        'sitemap_priority',
        'sitemap_changefreq',
        'description',
    ];

    protected array $testExtensionsToLoad = [
        'typo3conf/ext/yoast_seo',
        'typo3conf/ext/frontend_request',
        __DIR__ . '/../Fixtures/Extensions/test_records',
    ];

    #[Test]
    public function registeredRecordGetsSeoFieldsInTca(): void
    {
        $columns = array_keys($GLOBALS['TCA'][self::TABLE]['columns']);

        self::assertSame([], array_diff(self::SEO_FIELDS, $columns));
        self::assertStringContainsString('--palette--;;seo', $GLOBALS['TCA'][self::TABLE]['types']['0']['showitem']);
        self::assertSame([['tx_testrecords', 'item']], $GLOBALS['TCA'][self::TABLE]['yoast_seo']['getParameters']);
    }

    #[Test]
    public function registeredRecordGetsSeoFieldsInDatabase(): void
    {
        $columns = array_keys(
            $this->get(ConnectionPool::class)
                ->getConnectionForTable(self::TABLE)
                ->createSchemaManager()
                ->listTableColumns(self::TABLE)
        );

        self::assertSame([], array_diff(self::SEO_FIELDS, $columns));
    }

    #[Test]
    public function registryIsRebuiltFromTca(): void
    {
        $registry = new RecordRegistry();

        $record = $registry->getRecords()[self::TABLE] ?? null;

        self::assertNotNull($record);
        self::assertSame([['tx_testrecords', 'item']], $record->getGetParameters());
        self::assertTrue($record->shouldAddDescriptionField());
    }
}
