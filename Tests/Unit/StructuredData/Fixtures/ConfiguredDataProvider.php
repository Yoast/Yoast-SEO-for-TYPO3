<?php

/**
 * This file is part of the "yoast_seo" extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

declare(strict_types=1);

namespace YoastSeoForTypo3\YoastSeo\Tests\Unit\StructuredData\Fixtures;

use YoastSeoForTypo3\YoastSeo\StructuredData\StructuredDataProviderInterface;

/**
 * Returns the "data" entry of its provider configuration.
 */
class ConfiguredDataProvider implements StructuredDataProviderInterface
{
    /** @var array<string, mixed> */
    protected array $configuration = [];

    /**
     * @return array<array<string, mixed>>
     */
    public function getData(): array
    {
        return $this->configuration['data'] ?? [];
    }

    /**
     * @param array<string, mixed> $configuration
     */
    public function setConfiguration(array $configuration): void
    {
        $this->configuration = $configuration;
    }
}
