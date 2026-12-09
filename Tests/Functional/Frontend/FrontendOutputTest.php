<?php

/**
 * This file is part of the "yoast_seo" extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

declare(strict_types=1);

namespace YoastSeoForTypo3\YoastSeo\Tests\Functional\Frontend;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\TestingFramework\Core\Functional\Framework\Frontend\InternalRequest;
use YoastSeoForTypo3\YoastSeo\MetaTag\RecordMetaTagGenerator;
use YoastSeoForTypo3\YoastSeo\PageTitle\RecordPageTitleProvider;
use YoastSeoForTypo3\YoastSeo\StructuredData\BreadcrumbStructuredDataProvider;
use YoastSeoForTypo3\YoastSeo\StructuredData\SiteStructuredDataProvider;
use YoastSeoForTypo3\YoastSeo\StructuredData\StructuredDataProviderManager;
use YoastSeoForTypo3\YoastSeo\Tests\Functional\AbstractFunctionalTestCase;

#[CoversClass(StructuredDataProviderManager::class)]
#[CoversClass(BreadcrumbStructuredDataProvider::class)]
#[CoversClass(SiteStructuredDataProvider::class)]
#[CoversClass(RecordPageTitleProvider::class)]
#[CoversClass(RecordMetaTagGenerator::class)]
class FrontendOutputTest extends AbstractFunctionalTestCase
{
    private const FIXTURES = 'EXT:yoast_seo/Tests/Functional/Fixtures/Frontend/';

    protected array $testExtensionsToLoad = [
        'typo3conf/ext/yoast_seo',
        'typo3conf/ext/frontend_request',
        __DIR__ . '/../Fixtures/Extensions/test_records',
    ];

    protected array $pathsToLinkInTestInstance = [
        'typo3conf/ext/yoast_seo/Tests/Functional/Fixtures/Frontend/sites' => 'typo3conf/sites',
    ];

    protected array $configurationToUseInTestInstance = [
        'FE' => [
            // Record detail URLs in the tests carry no cHash
            'cacheHash' => ['enforceValidation' => false],
        ],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/Frontend/pages.csv');
        $this->setUpFrontendRootPage(1, [self::FIXTURES . 'page.typoscript']);
    }

    #[Test]
    public function rootPageHasWebSiteFollowedByBreadcrumb(): void
    {
        self::assertSame(
            [
                [
                    '@context' => 'https://schema.org',
                    '@type' => 'WebSite',
                    'url' => 'http://localhost/',
                    'name' => 'Home SEO title',
                ],
                [
                    '@context' => 'https://schema.org',
                    '@type' => 'BreadcrumbList',
                    'itemListElement' => [self::breadcrumbItem(1, 'http://localhost/', 'Home')],
                ],
            ],
            $this->getJsonLd($this->fetch('/'))
        );
    }

    #[Test]
    public function breadcrumbSkipsHiddenPagesAndPrefersNavTitle(): void
    {
        self::assertSame(
            [
                [
                    '@context' => 'https://schema.org',
                    '@type' => 'BreadcrumbList',
                    'itemListElement' => [
                        self::breadcrumbItem(1, 'http://localhost/', 'Home'),
                        self::breadcrumbItem(2, 'http://localhost/section', 'Section nav'),
                        self::breadcrumbItem(3, 'http://localhost/section/hidden/deep', 'Deep'),
                    ],
                ],
            ],
            $this->getJsonLd($this->fetch('/section/hidden/deep'))
        );
    }

    #[Test]
    public function breadcrumbContainsFoldersByDefault(): void
    {
        self::assertSame(
            ['Home', 'Folder', 'In folder'],
            $this->getBreadcrumbNames($this->fetch('/folder/in-folder'))
        );
    }

    #[Test]
    public function breadcrumbLeavesOutExcludedDoktypes(): void
    {
        $this->setUpFrontendRootPage(1, [self::FIXTURES . 'page.typoscript', self::FIXTURES . 'exclude_folders.typoscript']);

        self::assertSame(
            [
                self::breadcrumbItem(1, 'http://localhost/', 'Home'),
                self::breadcrumbItem(2, 'http://localhost/folder/in-folder', 'In folder'),
            ],
            $this->getJsonLd($this->fetch('/folder/in-folder'))[0]['itemListElement']
        );
    }

    #[Test]
    public function translatedPageHasTranslatedBreadcrumbAndMetaTags(): void
    {
        $html = $this->fetch('/de/abschnitt');

        self::assertSame(
            [
                self::breadcrumbItem(1, 'http://localhost/de/', 'Startseite'),
                self::breadcrumbItem(2, 'http://localhost/de/abschnitt', 'Abschnitt'),
            ],
            $this->getJsonLd($html)[0]['itemListElement']
        );
        self::assertSame('Abschnitt', $this->getTitle($html));
        self::assertSame('Beschreibung', $this->getMeta($html, 'description'));
    }

    #[Test]
    public function pageSeoFieldsAreRendered(): void
    {
        $html = $this->fetch('/section/hidden/deep');

        self::assertSame('Deep SEO title', $this->getTitle($html));
        self::assertSame('Deep description', $this->getMeta($html, 'description'));
        self::assertSame('noimageindex,noindex,nofollow', $this->getMeta($html, 'robots'));
        self::assertSame('Deep OG title', $this->getMeta($html, 'og:title'));
        self::assertSame('Deep OG description', $this->getMeta($html, 'og:description'));
        self::assertSame('Deep Twitter title', $this->getMeta($html, 'twitter:title'));
    }

    #[Test]
    public function emptyPageSeoFieldsFallBackToPageTitleWithoutEmptyMetaTags(): void
    {
        $html = $this->fetch('/section');

        self::assertSame('Section', $this->getTitle($html));
        self::assertNull($this->getMeta($html, 'description'));
        self::assertNull($this->getMeta($html, 'og:title'));
        self::assertNull($this->getMeta($html, 'twitter:title'));
    }

    #[Test]
    public function recordSeoFieldsReplacePageSeoFields(): void
    {
        $html = $this->fetch('/section?tx_testrecords[item]=1');

        self::assertSame('Item SEO title', $this->getTitle($html));
        self::assertSame('Item description', $this->getMeta($html, 'description'));
        self::assertSame('Item OG title', $this->getMeta($html, 'og:title'));
        self::assertSame('Item Twitter title', $this->getMeta($html, 'twitter:title'));
    }

    #[Test]
    #[DataProvider('invisibleRecordDataProvider')]
    public function invisibleRecordDoesNotReplacePageSeoFields(int $uid): void
    {
        $html = $this->fetch('/section?tx_testrecords[item]=' . $uid);

        self::assertSame('Section', $this->getTitle($html));
        self::assertNull($this->getMeta($html, 'description'));
    }

    public static function invisibleRecordDataProvider(): array
    {
        return [
            'hidden' => [3],
            'restricted to a frontend user group' => [4],
        ];
    }

    #[Test]
    public function translatedRecordSeoFieldsAreUsedOnTranslatedPage(): void
    {
        $html = $this->fetch('/de/abschnitt?tx_testrecords[item]=1');

        self::assertSame('Artikel SEO', $this->getTitle($html));
        self::assertSame('Artikel Beschreibung', $this->getMeta($html, 'description'));
    }

    private function fetch(string $path): string
    {
        $response = $this->executeFrontendSubRequest(new InternalRequest('http://localhost' . $path));
        self::assertSame(200, $response->getStatusCode());

        return (string)$response->getBody();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function getJsonLd(string $html): array
    {
        self::assertSame(1, preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $html, $matches));

        return json_decode($matches[1], true, flags: JSON_THROW_ON_ERROR);
    }

    /**
     * @return string[]
     */
    private function getBreadcrumbNames(string $html): array
    {
        return array_map(
            static fn(array $item): string => $item['item']['name'],
            $this->getJsonLd($html)[0]['itemListElement']
        );
    }

    private function getTitle(string $html): string
    {
        self::assertSame(1, preg_match('#<title>(.*?)</title>#', $html, $matches));

        return $matches[1];
    }

    private function getMeta(string $html, string $name): ?string
    {
        $pattern = '#<meta (?:name|property)="' . preg_quote($name, '#') . '" content="([^"]*)"#';

        return preg_match($pattern, $html, $matches) === 1 ? $matches[1] : null;
    }

    /**
     * @return array<string, mixed>
     */
    private static function breadcrumbItem(int $position, string $url, string $name): array
    {
        return [
            '@type' => 'ListItem',
            'position' => $position,
            'item' => ['@id' => $url, 'name' => $name],
        ];
    }
}
