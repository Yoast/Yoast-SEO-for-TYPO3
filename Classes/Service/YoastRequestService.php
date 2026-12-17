<?php

/**
 * This file is part of the "yoast_seo" extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

declare(strict_types=1);

namespace YoastSeoForTypo3\YoastSeo\Service;

use TYPO3\CMS\Core\Utility\GeneralUtility;
use YoastSeoForTypo3\YoastSeo\Service\Hmac\HmacGeneratorServiceInterface;

class YoastRequestService
{
    public function __construct(
        protected HmacGeneratorServiceInterface $hmacService
    ) {}

    public function generateSignature(string $url, int $workspaceId): string
    {
        return $this->hmacService->generate($url . '|' . $workspaceId);
    }

    /**
     * @param array<string, mixed> $serverParams
     */
    public function isValidRequest(array $serverParams): bool
    {
        return is_string($serverParams['HTTP_X_YOAST_PAGE_REQUEST'] ?? null)
            && hash_equals(
                $this->generateSignature(
                    GeneralUtility::getIndpEnv('TYPO3_REQUEST_URL'),
                    $this->getWorkspaceId($serverParams)
                ),
                $serverParams['HTTP_X_YOAST_PAGE_REQUEST']
            );
    }

    /**
     * Only trustworthy after isValidRequest(), as the workspace id is part of the signature.
     *
     * @param array<string, mixed> $serverParams
     */
    public function getWorkspaceId(array $serverParams): int
    {
        return (int)($serverParams['HTTP_X_YOAST_WORKSPACE'] ?? 0);
    }
}
