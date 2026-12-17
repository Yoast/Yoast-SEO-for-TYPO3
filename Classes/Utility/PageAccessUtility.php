<?php

/**
 * This file is part of the "yoast_seo" extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

declare(strict_types=1);

namespace YoastSeoForTypo3\YoastSeo\Utility;

use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\QueryHelper;
use TYPO3\CMS\Core\Database\Query\Restriction\DeletedRestriction;
use TYPO3\CMS\Core\Type\Bitmask\Permission;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use YoastSeoForTypo3\YoastSeo\Constants\TableNames;

class PageAccessUtility
{
    /**
     * Not keyed by backend user or workspace: assumes one of each per request.
     *
     * @var array<int, int[]>
     */
    protected static array $cache = [];

    /**
     * @return int[]
     */
    public static function getPageIds(int $pid): array
    {
        return self::$cache[$pid] ??= GeneralUtility::intExplode(
            ',',
            self::getTreeList($pid, 999, 0, self::getBackendUser()->getPagePermsClause(Permission::PAGE_SHOW))
        );
    }

    /**
     * Copied from EXT:core, removed in v12
     */
    protected static function getTreeList(int $id, int $depth, int $begin = 0, string $permClause = ''): string
    {
        if ($id < 0) {
            $id = abs($id);
        }
        $theList = $begin === 0 ? $id : '';
        if (!($id && $depth > 0)) {
            return (string)$theList;
        }

        $queryBuilder = GeneralUtility::makeInstance(ConnectionPool::class)->getQueryBuilderForTable(TableNames::PAGES);
        $queryBuilder->getRestrictions()->removeAll()
            ->add(GeneralUtility::makeInstance(DeletedRestriction::class))
            ->add(WorkspaceUtility::createRestriction());
        $queryBuilder->select('uid', 't3ver_oid')
            ->from(TableNames::PAGES)
            ->where(
                $queryBuilder->expr()->eq('pid', $queryBuilder->createNamedParameter($id, Connection::PARAM_INT)),
                $queryBuilder->expr()->eq('sys_language_uid', 0)
            )
            ->orderBy('uid');
        if ($permClause !== '') {
            $queryBuilder->andWhere(QueryHelper::stripLogicalOperatorPrefix($permClause));
        }
        foreach ($queryBuilder->executeQuery()->fetchAllAssociative() as $row) {
            // A page moved in a workspace is found as its move pointer, which carries the live uid in t3ver_oid
            $row['uid'] = (int)$row['t3ver_oid'] ?: (int)$row['uid'];
            if ($begin <= 0) {
                $theList .= ',' . $row['uid'];
            }
            if ($depth > 1) {
                $theSubList = self::getTreeList($row['uid'], $depth - 1, $begin - 1, $permClause);
                if (!empty($theList) && !empty($theSubList) && ($theSubList[0] !== ',')) {
                    $theList .= ',';
                }
                $theList .= $theSubList;
            }
        }
        return (string)$theList;
    }

    protected static function getBackendUser(): BackendUserAuthentication
    {
        return $GLOBALS['BE_USER'];
    }
}
