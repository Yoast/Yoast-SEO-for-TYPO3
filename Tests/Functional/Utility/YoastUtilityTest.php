<?php

/**
 * This file is part of the "yoast_seo" extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

declare(strict_types=1);

namespace YoastSeoForTypo3\YoastSeo\Tests\Functional\Utility;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use YoastSeoForTypo3\YoastSeo\Tests\Functional\AbstractFunctionalTestCase;
use YoastSeoForTypo3\YoastSeo\Utility\YoastUtility;

#[CoversClass(YoastUtility::class)]
class YoastUtilityTest extends AbstractFunctionalTestCase
{
    protected array $coreExtensionsToLoad = [
        'seo',
        'workspaces',
    ];

    protected const DEFAULT_DOKTYPES = [1, 6];
    protected const EXTCONF_DOKTYPES = [2, 3];

    protected array $configurationToUseInTestInstance = [
        'EXTCONF' => [
            'yoast_seo' => [
                'allowedDoktypes' => self::EXTCONF_DOKTYPES,
            ],
        ],
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->importCSVDataSet(__DIR__ . '/../Fixtures/be_users.csv');
        $this->setUpBackendUser(1);
    }

    #[Test]
    public function getAllowedDoktypesReturnsAllowedDoktypes(): void
    {
        $allowedDoktypes = YoastUtility::getAllowedDoktypes();

        self::assertSame(array_merge(self::DEFAULT_DOKTYPES, self::EXTCONF_DOKTYPES), $allowedDoktypes);
    }

    #[DataProvider('areTheRightDoktypesExtractedFromConfigurationDataProvider')]
    #[Test]
    public function areTheRightDoktypesExtractedFromConfiguration(array $inputArray, array $expected): void
    {
        $actual = YoastUtility::getAllowedDoktypes($inputArray);

        self::assertEquals($expected, $actual);
    }

    public static function areTheRightDoktypesExtractedFromConfigurationDataProvider(): array
    {
        return [
            'empty configuration array should return default and test EXTCONF allowedDoktypes' => [
                [],
                array_merge(self::DEFAULT_DOKTYPES, self::EXTCONF_DOKTYPES),
            ],
            'configuration array with doktypes 1 and 10 should not return doktype 1 more than once' => [
                [
                    'allowedDoktypes' => [
                        'page' => 1,
                        'custom' => 10,
                    ],
                ],
                array_merge(self::DEFAULT_DOKTYPES, self::EXTCONF_DOKTYPES, [10]),
            ],
            'configuration array with doktype 10 should return default and test EXTCONF allowedDoktypes plus doktype 10' => [
                [
                    'allowedDoktypes' => [
                        'custom' => 10,
                    ],
                ],
                array_merge(self::DEFAULT_DOKTYPES, self::EXTCONF_DOKTYPES, [10]),
            ],
            'configuration array with doktypes 1 (different key) and 6 should not return doktype 1 more than once' => [
                [
                    'allowedDoktypes' => [
                        'duplicateDoktype' => 1,
                        'custom' => 10,
                    ],
                ],
                array_merge(self::DEFAULT_DOKTYPES, self::EXTCONF_DOKTYPES, [10]),
            ],
        ];
    }

    #[Test]
    public function relatedKeyphrasesIgnoreWorkspaceVersionsInLive(): void
    {
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/related_keyphrases_workspace.csv');

        self::assertSame(['rk1' => 'live keyword', 'rk2' => 'removed keyword'], $this->getRelatedKeywords());
    }

    #[Test]
    public function relatedKeyphrasesShowWorkspaceState(): void
    {
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/related_keyphrases_workspace.csv');
        $this->switchToWorkspace(1);

        self::assertSame(['rk1' => 'draft keyword', 'rk5' => 'new keyword'], $this->getRelatedKeywords());
    }

    /**
     * @return array<string, string>
     */
    private function getRelatedKeywords(): array
    {
        return array_map(
            static fn(array $keyphrase): string => $keyphrase['keyword'],
            YoastUtility::getRelatedKeyphrases('pages', 1)
        );
    }
}
