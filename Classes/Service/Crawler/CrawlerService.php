<?php

/**
 * This file is part of the "yoast_seo" extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

declare(strict_types=1);

namespace YoastSeoForTypo3\YoastSeo\Service\Crawler;

use TYPO3\CMS\Core\Cache\Frontend\FrontendInterface;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Registry;
use YoastSeoForTypo3\YoastSeo\Constants\TableNames;
use YoastSeoForTypo3\YoastSeo\Utility\PageAccessUtility;
use YoastSeoForTypo3\YoastSeo\Utility\WorkspaceUtility;
use YoastSeoForTypo3\YoastSeo\Utility\YoastUtility;

class CrawlerService
{
    protected const REGISTRY_NAMESPACE = 'tx_yoastseo';
    protected const REGISTRY_KEY = 'crawler-%d-%d';
    protected const INDEX_CHUNK = 50;

    public function __construct(
        protected FrontendInterface $cache,
        protected Registry $registry,
        protected ConnectionPool $connectionPool,
    ) {}

    public function getAmountOfPages(int $site, int $languageId): int
    {
        return count($this->getPagesToIndex($site, $languageId));
    }

    /**
     * @return array{pages: array<int>, current: int, nextOffset: int, total: int}
     */
    public function getIndexInformation(int $site, int $languageId, int $offset = 0): array
    {
        $pagesToIndex = $this->getPagesToIndex($site, $languageId);
        $total = count($pagesToIndex);

        $progressInformation = $this->getProgressInformation($site, $languageId);
        $currentOffset = $offset > 0 ? $offset : ($progressInformation['offset'] ?? 0);
        $this->setProgressInformation($site, $languageId, $currentOffset, $total);

        return [
            'pages' => array_splice($pagesToIndex, $currentOffset, self::INDEX_CHUNK),
            'current' => $currentOffset,
            'nextOffset' => $currentOffset + self::INDEX_CHUNK,
            'total' => $total,
        ];
    }

    /**
     * @return array{offset?: int, total?: int}
     */
    public function getProgressInformation(int $site, int $languageId): array
    {
        return (array)$this->registry->get(
            self::REGISTRY_NAMESPACE,
            sprintf(self::REGISTRY_KEY, $site, $languageId),
            []
        );
    }

    protected function setProgressInformation(int $site, int $languageId, int $offset, int $total): void
    {
        $this->registry->set(
            self::REGISTRY_NAMESPACE,
            sprintf(self::REGISTRY_KEY, $site, $languageId),
            [
                'offset' => $offset,
                'total' => $total,
            ]
        );
    }

    public function resetProgressInformation(int $site, int $languageId): void
    {
        $this->registry->remove(self::REGISTRY_NAMESPACE, sprintf(self::REGISTRY_KEY, $site, $languageId));
    }

    /**
     * @return int[]
     */
    protected function getPagesToIndex(int $site, int $languageId): array
    {
        $cacheIdentifier = 'YoastSeoCrawler' . $site . '-' . $languageId;
        if (($pagesToIndex = $this->cache->get($cacheIdentifier)) === false) {
            $treeList = PageAccessUtility::getPageIds($site);
            $pagesToIndex = [];
            foreach (array_chunk($treeList, 1000) as $treeChunk) {
                $queryBuilder = $this->connectionPool->getQueryBuilderForTable(TableNames::PAGES);
                $queryBuilder->getRestrictions()->add(WorkspaceUtility::createRestriction());

                if ($languageId > 0) {
                    $select = 'l10n_parent';
                    $constraints = [
                        $queryBuilder->expr()->eq('sys_language_uid', $languageId),
                        $queryBuilder->expr()->in(
                            'l10n_parent',
                            $treeChunk
                        ),
                        $queryBuilder->expr()->eq('tx_yoastseo_disable_analysis', 0),
                    ];
                } else {
                    $select = 'uid';
                    $constraints = [
                        $queryBuilder->expr()->in(
                            'uid',
                            $treeChunk
                        ),
                        $queryBuilder->expr()->eq('tx_yoastseo_disable_analysis', 0),
                    ];
                }

                $pages = $queryBuilder->select($select)
                    ->from(TableNames::PAGES)
                    ->where(
                        $queryBuilder->expr()->in(
                            'doktype',
                            YoastUtility::getAllowedDoktypes()
                        ),
                        ...$constraints
                    )->executeQuery()->fetchAllAssociative();
                $pagesToIndex = array_merge($pagesToIndex, array_column($pages, $select));
            }
            if (count($pagesToIndex) > 0) {
                $this->cache->set($cacheIdentifier, $pagesToIndex);
            }
        }
        return $pagesToIndex;
    }
}
