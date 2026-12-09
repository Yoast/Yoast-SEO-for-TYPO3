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
use PHPUnit\Framework\Attributes\Test;
use YoastSeoForTypo3\YoastSeo\Tests\Functional\AbstractFunctionalTestCase;
use YoastSeoForTypo3\YoastSeo\Utility\PageAccessUtility;

#[CoversClass(PageAccessUtility::class)]
class PageAccessUtilityTest extends AbstractFunctionalTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/page_access_tree.csv');
        // Static cache survives between tests in the same process
        (new \ReflectionProperty(PageAccessUtility::class, 'cache'))->setValue(null, []);
    }

    #[Test]
    public function adminGetsWholeTreeWithoutDeletedAndTranslatedPages(): void
    {
        $this->setUpBackendUser(1);

        self::assertSame([1, 2, 3, 4, 5], PageAccessUtility::getPageIds(1));
    }

    #[Test]
    public function editorDoesNotGetSubtreeWithoutShowPermission(): void
    {
        $this->setUpBackendUser(2);

        self::assertSame([1, 2, 3], PageAccessUtility::getPageIds(1));
    }

    #[Test]
    public function differentRootPagesReturnDifferentTrees(): void
    {
        $this->setUpBackendUser(1);

        self::assertSame([1, 2, 3, 4, 5], PageAccessUtility::getPageIds(1));
        self::assertSame([10, 11], PageAccessUtility::getPageIds(10));
    }

    #[Test]
    public function negativePageIdIsTreatedAsPositive(): void
    {
        $this->setUpBackendUser(1);

        self::assertSame([10, 11], PageAccessUtility::getPageIds(-10));
    }
}
