<?php

/**
 * This file is part of the "yoast_seo" extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

declare(strict_types=1);

namespace YoastSeoForTypo3\YoastSeo\DataProviders;

use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Platform\PlatformInformation;
use TYPO3\CMS\Core\Database\Query\Expression\CompositeExpression;
use TYPO3\CMS\Core\Database\Query\QueryBuilder;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use YoastSeoForTypo3\YoastSeo\Constants\TableNames;
use YoastSeoForTypo3\YoastSeo\Service\Overview\Dto\DataProviderRequest;
use YoastSeoForTypo3\YoastSeo\Utility\PageAccessUtility;
use YoastSeoForTypo3\YoastSeo\Utility\WorkspaceUtility;

abstract class AbstractOverviewDataProvider implements OverviewDataProviderInterface
{
    protected const PAGES_FIELDS = [
        'uid',
        'doktype',
        'hidden',
        'starttime',
        'endtime',
        'fe_group',
        't3ver_oid',
        't3ver_state',
        'nav_hide',
        'is_siteroot',
        'module',
        'content_from_pid',
        'extendToSubpages',
        'sys_language_uid',
        'title',
        'seo_title',
        'tx_yoastseo_score_readability',
        'tx_yoastseo_score_seo',
    ];

    protected DataProviderRequest $dataProviderRequest;

    public function initialize(DataProviderRequest $dataProviderRequest): void
    {
        $this->dataProviderRequest = $dataProviderRequest;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function process(): array
    {
        $pages = [];
        foreach (array_chunk($this->getPageIds(), $this->getMaxBindParameters() - 10) as $chunk) {
            $query = $this->getResults($chunk);
            if ($query === null) {
                continue;
            }
            foreach ($query->fetchAllAssociative() as $page) {
                $pages[] = $page;
            }
        }

        return array_values(array_filter(
            WorkspaceUtility::overlayRows(TableNames::PAGES, $pages),
            $this->shouldInclude(...)
        ));
    }

    /**
     * Re-checks constraints on versioned fields, as a workspace version may differ from the row the query matched.
     *
     * @param array<string, mixed> $page
     */
    protected function shouldInclude(array $page): bool
    {
        return true;
    }

    /**
     * Matches live pages and all their versions in the current workspace, resolved by process().
     */
    protected function createQueryBuilder(): QueryBuilder
    {
        $queryBuilder = GeneralUtility::makeInstance(ConnectionPool::class)->getQueryBuilderForTable(TableNames::PAGES);
        $queryBuilder->getRestrictions()->add(WorkspaceUtility::createRestriction(true));
        return $queryBuilder;
    }

    /**
     * @param int[] $pageIds
     */
    protected function createPageIdsConstraint(QueryBuilder $queryBuilder, array $pageIds): CompositeExpression|string
    {
        if ($this->dataProviderRequest->getLanguage() > 0) {
            return $queryBuilder->expr()->in($GLOBALS['TCA'][TableNames::PAGES]['ctrl']['transOrigPointerField'], $pageIds);
        }

        $versionedPageIds = array_filter($pageIds);
        if (WorkspaceUtility::getCurrentWorkspaceId() === 0 || $versionedPageIds === []) {
            return $queryBuilder->expr()->in('uid', $pageIds);
        }
        return $queryBuilder->expr()->or(
            $queryBuilder->expr()->in('uid', $pageIds),
            $queryBuilder->expr()->in('t3ver_oid', $versionedPageIds)
        );
    }

    public function getNumberOfItems(): int
    {
        // Result::rowCount() is not reliable for SELECT statements (always 0 on SQLite)
        return count($this->process());
    }

    /**
     * @return int[]
     */
    protected function getPageIds(): array
    {
        return PageAccessUtility::getPageIds($this->dataProviderRequest->getId());
    }

    /**
     * @return int<999, max>
     */
    protected function getMaxBindParameters(): int
    {
        $connection = GeneralUtility::makeInstance(ConnectionPool::class)->getConnectionForTable(TableNames::PAGES);
        return max(999, PlatformInformation::getMaxBindParameters($connection->getDatabasePlatform()));
    }
}
