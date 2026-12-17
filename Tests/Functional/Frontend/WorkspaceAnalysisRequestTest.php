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
use PHPUnit\Framework\Attributes\Test;
use TYPO3\TestingFramework\Core\Functional\Framework\Frontend\InternalRequest;
use YoastSeoForTypo3\YoastSeo\Middleware\PageRequestMiddleware;
use YoastSeoForTypo3\YoastSeo\Record\RecordService;
use YoastSeoForTypo3\YoastSeo\Service\YoastRequestService;
use YoastSeoForTypo3\YoastSeo\Tests\Functional\AbstractFunctionalTestCase;

#[CoversClass(PageRequestMiddleware::class)]
#[CoversClass(RecordService::class)]
class WorkspaceAnalysisRequestTest extends AbstractFunctionalTestCase
{
    private const FIXTURES = 'EXT:yoast_seo/Tests/Functional/Fixtures/Frontend/';

    protected array $coreExtensionsToLoad = [
        'seo',
        'workspaces',
    ];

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
            'cacheHash' => ['enforceValidation' => false],
        ],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/Frontend/pages.csv');
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/Frontend/workspace.csv');
        $this->setUpFrontendRootPage(1, [self::FIXTURES . 'page.typoscript']);
    }

    protected function tearDown(): void
    {
        unset($_SERVER['REQUEST_URI']);
        parent::tearDown();
    }

    #[Test]
    public function signedWorkspaceRequestRendersWorkspaceVersion(): void
    {
        $html = $this->fetch('/section', 1);

        self::assertStringContainsString('<title>Section draft SEO title</title>', $html);
        self::assertStringContainsString('content="Draft description"', $html);
    }

    #[Test]
    public function signedWorkspaceRequestResolvesPageCreatedInWorkspace(): void
    {
        self::assertStringContainsString('<title>New draft SEO title</title>', $this->fetch('/new-draft', 1));
    }

    #[Test]
    public function signedWorkspaceRequestRendersWorkspaceVersionOfRecord(): void
    {
        $html = $this->fetch('/section?tx_testrecords[item]=1', 1);

        self::assertStringContainsString('<title>Item draft SEO title</title>', $html);
        self::assertStringContainsString('content="Item draft description"', $html);
    }

    #[Test]
    public function signedLiveRequestRendersLiveVersion(): void
    {
        self::assertStringContainsString('<title>Section</title>', $this->fetch('/section', 0));
    }

    #[Test]
    public function workspaceHeaderWithoutMatchingSignatureIsIgnored(): void
    {
        self::assertStringContainsString('<title>Section</title>', $this->fetch('/section', 1, 0));
    }

    private function fetch(string $path, int $workspaceId, ?int $signedWorkspaceId = null): string
    {
        $_SERVER['REQUEST_URI'] = $path;
        $signature = $this->get(YoastRequestService::class)->generateSignature(
            'http://localhost' . $path,
            $signedWorkspaceId ?? $workspaceId
        );
        $request = (new InternalRequest('http://localhost' . $path))->withServerParams([
            'SCRIPT_NAME' => '/index.php',
            'HTTP_HOST' => 'localhost',
            'SERVER_NAME' => 'localhost',
            'HTTPS' => 'off',
            'REMOTE_ADDR' => '127.0.0.1',
            'HTTP_X_YOAST_PAGE_REQUEST' => $signature,
            'HTTP_X_YOAST_WORKSPACE' => (string)$workspaceId,
        ]);

        $response = $this->executeFrontendSubRequest($request);
        self::assertSame(200, $response->getStatusCode());
        return (string)$response->getBody();
    }
}
