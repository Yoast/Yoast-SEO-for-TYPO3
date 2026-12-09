<?php

/**
 * This file is part of the "yoast_seo" extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

declare(strict_types=1);

namespace YoastSeoForTypo3\YoastSeo\Tests\Functional\Service\SnippetPreview;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Frontend\Page\CacheHashCalculator;
use YoastSeoForTypo3\YoastSeo\Service\SnippetPreview\SnippetPreviewRequestDataGenerator;
use YoastSeoForTypo3\YoastSeo\Service\UrlService;
use YoastSeoForTypo3\YoastSeo\Tests\Functional\AbstractFunctionalTestCase;

#[CoversClass(SnippetPreviewRequestDataGenerator::class)]
class SnippetPreviewRequestDataGeneratorTest extends AbstractFunctionalTestCase
{
    protected array $testExtensionsToLoad = [
        'typo3conf/ext/yoast_seo',
        'typo3conf/ext/frontend_request',
        __DIR__ . '/../../Fixtures/Extensions/test_records',
    ];

    protected SnippetPreviewRequestDataGenerator $subject;

    protected function setUp(): void
    {
        parent::setUp();
        $this->importCSVDataSet(__DIR__ . '/../../Fixtures/be_users.csv');
        $this->importCSVDataSet(__DIR__ . '/../../Fixtures/snippet_preview_records.csv');
        $this->setUpBackendUser(1);
        $this->subject = new SnippetPreviewRequestDataGenerator(
            GeneralUtility::makeInstance(CacheHashCalculator::class),
            self::createStub(UrlService::class)
        );
    }

    #[Test]
    public function recordIsMappedToConfiguredPreviewPageWithValidCacheHash(): void
    {
        $requestData = $this->getRequestData(3, 1, 'tx_testrecords_item');

        self::assertSame(2, $requestData['pageId']);
        self::assertSame(0, $requestData['languageId']);

        parse_str(ltrim($requestData['additionalGetVars'], '&'), $parameters);
        self::assertSame(['item' => '1', 'controller' => 'Item', 'action' => 'show'], $parameters['tx_testrecords']);

        $queryWithoutCacheHash = preg_replace('/&cHash=[^&]*/', '', $requestData['additionalGetVars']);
        self::assertSame(
            GeneralUtility::makeInstance(CacheHashCalculator::class)->generateForParameters('&id=2' . $queryWithoutCacheHash),
            $parameters['cHash']
        );
    }

    #[Test]
    public function translatedRecordUsesDefaultLanguageUidWhenConfigured(): void
    {
        $requestData = $this->getRequestData(3, 2, 'tx_testrecords_item');

        self::assertSame(2, $requestData['pageId']);
        self::assertSame(1, $requestData['languageId']);
        parse_str(ltrim($requestData['additionalGetVars'], '&'), $parameters);
        self::assertSame('1', $parameters['tx_testrecords']['item']);
    }

    #[Test]
    public function recordInFolderWithoutPreviewPageFallsBackToSiteRootWithoutCacheHash(): void
    {
        $requestData = $this->getRequestData(4, 3, 'tx_testrecords_item');

        self::assertSame(1, $requestData['pageId']);
        parse_str(ltrim($requestData['additionalGetVars'], '&'), $parameters);
        self::assertSame(['tx_testrecords' => ['item' => '3']], $parameters);
    }

    #[Test]
    public function translatedPageIsPreviewedOnItsDefaultLanguagePage(): void
    {
        self::assertSame(
            ['pageId' => 2, 'languageId' => 1, 'additionalGetVars' => ''],
            $this->getRequestData(5, 5, 'pages')
        );
    }

    /**
     * @return array<string, int|string>
     */
    private function getRequestData(int $effectivePid, int $uid, string $tableName): array
    {
        return $this->subject->getRequestData([
            'effectivePid' => $effectivePid,
            'vanillaUid' => $uid,
            'tableName' => $tableName,
        ])->toArray();
    }
}
