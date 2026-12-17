<?php

/**
 * This file is part of the "yoast_seo" extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

declare(strict_types=1);

namespace YoastSeoForTypo3\YoastSeo\Widgets\Provider;

use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Type\Bitmask\Permission;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use YoastSeoForTypo3\YoastSeo\Constants\TableNames;
use YoastSeoForTypo3\YoastSeo\Traits\BackendUserTrait;
use YoastSeoForTypo3\YoastSeo\Utility\WorkspaceUtility;

class OrphanedContentDataProvider implements PageProviderInterface
{
    use BackendUserTrait;

    public function __construct(
        /** @var int[] */
        private array $excludedDoktypes,
        private int $limit
    ) {
        $this->limit = $limit ?: 5;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getPages(): array
    {
        $qb = GeneralUtility::makeInstance(ConnectionPool::class)->getQueryBuilderForTable(TableNames::SYS_REFINDEX);

        $constraints = [
            $qb->expr()->eq('ref_table', $qb->createNamedParameter(TableNames::PAGES)),
            $qb->expr()->in('workspace', [0, WorkspaceUtility::getCurrentWorkspaceId()]),
            $qb->expr()->notIn(
                'field',
                $qb->createNamedParameter([
                    'l10n_parent',
                    'db_mountpoints',
                ], Connection::PARAM_STR_ARRAY)
            ),
        ];

        $refs = $qb->select('ref_uid')
            ->from(TableNames::SYS_REFINDEX)
            ->where(...$constraints)
            ->groupBy('ref_uid')
            ->executeQuery()
            ->fetchAllAssociative();

        $pageIds = [];
        foreach ($refs as $ref) {
            $pageIds[] = $ref['ref_uid'];
        }

        $items = [];
        $counter = 0;
        $iterator = 0;

        $constraints = [];
        if (count($pageIds)) {
            $constraints = [
                $qb->expr()->notIn('p.doktype', $this->excludedDoktypes),
                $qb->expr()->notIn('p.uid', $pageIds),
            ];
        }

        $qb = GeneralUtility::makeInstance(ConnectionPool::class)->getQueryBuilderForTable(TableNames::PAGES);
        $qb->getRestrictions()->add(WorkspaceUtility::createRestriction());
        while ($counter < $this->limit) {
            $row = $qb->select('p.*')
                ->from(TableNames::PAGES, 'p')
                ->where(...$constraints)
                ->orderBy('tstamp', 'DESC')
                ->setFirstResult($iterator)
                ->setMaxResults(1)
                ->executeQuery()
                ->fetchAssociative();

            if ($row === false) {
                // Likely fewer pages than the limit, prevent infinite loop
                break;
            }

            $iterator++;

            $row = WorkspaceUtility::overlayRecord(TableNames::PAGES, $row);
            if ($row === null || !$this->getBackendUser()->doesUserHaveAccess($row, Permission::PAGE_SHOW)) {
                continue;
            }

            $items[] = $row;
            $counter++;
        }

        return $items;
    }
}
