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
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Domain\Repository\PageRepository;
use TYPO3\CMS\Core\Http\ServerRequest;
use YoastSeoForTypo3\YoastSeo\Record\Record;
use YoastSeoForTypo3\YoastSeo\Record\RecordRegistry;
use YoastSeoForTypo3\YoastSeo\Record\RecordService;
use YoastSeoForTypo3\YoastSeo\Tests\Functional\AbstractFunctionalTestCase;

#[CoversClass(RecordService::class)]
class RecordServiceTest extends AbstractFunctionalTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/tt_content_visibility.csv');
        RecordRegistry::getInstance()->addRecord('tt_content')
            ->setTitleField('header')
            ->setGetParameters([['tx_test', 'record']]);
    }

    protected function tearDown(): void
    {
        RecordRegistry::getInstance()->removeRecord('tt_content');
        unset($GLOBALS['TYPO3_REQUEST']);
        parent::tearDown();
    }

    #[Test]
    public function visibleRecordIsActiveWithItsData(): void
    {
        $activeRecord = $this->getActiveRecordForRequest(['tx_test' => ['record' => '1']]);

        self::assertInstanceOf(Record::class, $activeRecord);
        self::assertSame(1, $activeRecord->getRecordUid());
        self::assertSame('Visible', $activeRecord->getRecordData()['header']);
    }

    #[Test]
    #[DataProvider('invisibleRecordDataProvider')]
    public function invisibleRecordIsNotActive(int $uid): void
    {
        self::assertNull($this->getActiveRecordForRequest(['tx_test' => ['record' => (string)$uid]]));
    }

    public static function invisibleRecordDataProvider(): array
    {
        return [
            'hidden' => [2],
            'deleted' => [3],
            'starttime in the future' => [4],
            'endtime in the past' => [5],
            'restricted to a frontend user group' => [6],
            'not existing' => [99],
        ];
    }

    #[Test]
    public function requestWithoutRecordParameterHasNoActiveRecord(): void
    {
        self::assertNull($this->getActiveRecordForRequest(['tx_other' => ['record' => '1']]));
    }

    /**
     * @param array<string, mixed> $queryParams
     */
    private function getActiveRecordForRequest(array $queryParams): ?Record
    {
        $GLOBALS['TYPO3_REQUEST'] = (new ServerRequest('http://localhost/'))->withQueryParams($queryParams);

        return (new RecordService(
            $this->get(ConnectionPool::class),
            $this->get(PageRepository::class)
        ))->getActiveRecord();
    }
}
