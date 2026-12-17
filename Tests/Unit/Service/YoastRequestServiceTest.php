<?php

/**
 * This file is part of the "yoast_seo" extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

declare(strict_types=1);

namespace YoastSeoForTypo3\YoastSeo\Tests\Unit\Service;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;
use YoastSeoForTypo3\YoastSeo\Service\Hmac\HmacGeneratorServiceInterface;
use YoastSeoForTypo3\YoastSeo\Service\YoastRequestService;

#[CoversClass(YoastRequestService::class)]
class YoastRequestServiceTest extends UnitTestCase
{
    protected YoastRequestService $subject;

    protected function setUp(): void
    {
        parent::setUp();
        $_SERVER['HTTP_HOST'] = 'example.com';
        $_SERVER['REQUEST_URI'] = '/page';

        $hmacService = $this->createMock(HmacGeneratorServiceInterface::class);
        $hmacService->method('generate')->willReturnCallback(static fn(string $input): string => 'signed:' . $input);
        $this->subject = new YoastRequestService($hmacService);
    }

    protected function tearDown(): void
    {
        unset($_SERVER['HTTP_HOST'], $_SERVER['REQUEST_URI']);
        parent::tearDown();
    }

    #[Test]
    public function requestSignedForItsUrlAndWorkspaceIsValid(): void
    {
        self::assertTrue($this->subject->isValidRequest([
            'HTTP_X_YOAST_PAGE_REQUEST' => $this->subject->generateSignature('http://example.com/page', 2),
            'HTTP_X_YOAST_WORKSPACE' => '2',
        ]));
    }

    #[Test]
    public function requestWithTamperedWorkspaceIsInvalid(): void
    {
        self::assertFalse($this->subject->isValidRequest([
            'HTTP_X_YOAST_PAGE_REQUEST' => $this->subject->generateSignature('http://example.com/page', 0),
            'HTTP_X_YOAST_WORKSPACE' => '2',
        ]));
    }

    #[Test]
    public function requestWithoutSignatureIsInvalid(): void
    {
        self::assertFalse($this->subject->isValidRequest([]));
    }

    #[Test]
    public function workspaceDefaultsToLive(): void
    {
        self::assertSame(0, $this->subject->getWorkspaceId([]));
    }
}
