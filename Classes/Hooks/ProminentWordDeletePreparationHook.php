<?php

/**
 * This file is part of the "yoast_seo" extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

declare(strict_types=1);

namespace YoastSeoForTypo3\YoastSeo\Hooks;

use Symfony\Component\DependencyInjection\Attribute\Autoconfigure;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use YoastSeoForTypo3\YoastSeo\Constants\TableNames;
use YoastSeoForTypo3\YoastSeo\Utility\WorkspaceUtility;

#[Autoconfigure(public: true)]
class ProminentWordDeletePreparationHook
{
    protected bool $hasGrantedModifyAccess = false;

    public function __construct(
        protected readonly ConnectionPool $connectionPool,
    ) {}

    /**
     * DataHandler refuses to delete a page for editors without modify access to
     * the prominent word table when rows of it exist in the page tree. The rows
     * are regenerated analysis results, so they are removed before that check.
     * A workspace only stages the delete and must keep the live rows: there the
     * check is passed by granting access for this command, and the rows are
     * removed once the delete is published.
     */
    public function processCmdmap_preProcess(
        string $command,
        string $table,
        string|int $id,
        mixed $value,
        DataHandler $dataHandler,
    ): void {
        if ($table !== TableNames::PAGES) {
            return;
        }

        if ($command === 'delete' && $dataHandler->BE_USER->workspace !== 0) {
            $this->grantModifyAccess($dataHandler);
            return;
        }

        $version = WorkspaceUtility::getVersionToPublish($command, $table, $value);
        if ($command === 'delete' || ($version !== null && WorkspaceUtility::isDeletePlaceholder($version))) {
            $this->deleteProminentWordsInTree((int)$id);
        }
    }

    public function processCmdmap_postProcess(
        string $command,
        string $table,
        string|int $id,
        mixed $value,
        DataHandler $dataHandler,
    ): void {
        if (!$this->hasGrantedModifyAccess) {
            return;
        }
        $this->hasGrantedModifyAccess = false;
        $tables = GeneralUtility::trimExplode(',', (string)($dataHandler->BE_USER->groupData['tables_modify'] ?? ''), true);
        $dataHandler->BE_USER->groupData['tables_modify'] = implode(',', array_diff($tables, [TableNames::PROMINENT_WORD]));
    }

    protected function grantModifyAccess(DataHandler $dataHandler): void
    {
        if ($dataHandler->BE_USER->check('tables_modify', TableNames::PROMINENT_WORD)) {
            return;
        }
        $this->hasGrantedModifyAccess = true;
        $tablesModify = (string)($dataHandler->BE_USER->groupData['tables_modify'] ?? '');
        $dataHandler->BE_USER->groupData['tables_modify'] = ltrim($tablesModify . ',' . TableNames::PROMINENT_WORD, ',');
    }

    protected function deleteProminentWordsInTree(int $pageId): void
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable(TableNames::PROMINENT_WORD);
        $queryBuilder->delete(TableNames::PROMINENT_WORD)
            ->where(
                $queryBuilder->expr()->in(
                    'pid',
                    $queryBuilder->createNamedParameter($this->getPageIdsInTree($pageId), Connection::PARAM_INT_ARRAY)
                )
            )
            ->executeStatement();
    }

    /**
     * @return list<int>
     */
    protected function getPageIdsInTree(int $pageId): array
    {
        $pageIds = [$pageId];
        $parentIds = [$pageId];
        while ($parentIds !== []) {
            $queryBuilder = $this->connectionPool->getQueryBuilderForTable(TableNames::PAGES);
            $queryBuilder->getRestrictions()->removeAll();
            $parentIds = array_map('intval', $queryBuilder->select('uid')
                ->from(TableNames::PAGES)
                ->where(
                    $queryBuilder->expr()->in(
                        'pid',
                        $queryBuilder->createNamedParameter($parentIds, Connection::PARAM_INT_ARRAY)
                    )
                )
                ->executeQuery()
                ->fetchFirstColumn());
            $pageIds = [...$pageIds, ...$parentIds];
        }
        return $pageIds;
    }
}
