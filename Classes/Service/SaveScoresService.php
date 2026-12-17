<?php

/**
 * This file is part of the "yoast_seo" extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

declare(strict_types=1);

namespace YoastSeoForTypo3\YoastSeo\Service;

use Doctrine\DBAL\Exception;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\Restriction\DeletedRestriction;
use YoastSeoForTypo3\YoastSeo\Constants\TableNames;
use YoastSeoForTypo3\YoastSeo\Utility\WorkspaceUtility;

class SaveScoresService
{
    public function __construct(
        protected ConnectionPool $connectionPool
    ) {}

    /**
     * @param array<string, string> $data
     */
    public function save(array $data): void
    {
        try {
            $record = $this->getRecord($data);
        } catch (\Exception) {
            return;
        }

        if ($record === null || !isset($data['readabilityScore'], $data['seoScore'])) {
            return;
        }

        // In a workspace only its own versions may change: scores of an unchanged live record are discarded
        $workspaceId = WorkspaceUtility::getCurrentWorkspaceId();
        if ((int)($record['t3ver_wsid'] ?? 0) !== $workspaceId) {
            return;
        }

        $connection = $this->connectionPool->getConnectionForTable($data['table']);
        if (!$this->columnsExist($connection, $data['table'])) {
            return;
        }
        $connection->update($data['table'], [
            'tx_yoastseo_score_readability' => (string)$data['readabilityScore'],
            'tx_yoastseo_score_seo' => (string)$data['seoScore'],
        ], ['uid' => (int)($record['_ORIG_uid'] ?? $record['uid'])]);
    }

    /**
     * Returns the record as seen in the current workspace, with the version uid in _ORIG_uid.
     *
     * @param array<string, string> $data
     * @return array<string, mixed>|null
     * @throws Exception
     */
    protected function getRecord(array $data): ?array
    {
        $table = $data['table'];
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable($table);
        $queryBuilder->getRestrictions()->removeAll()
            ->add(new DeletedRestriction())
            ->add(WorkspaceUtility::createRestriction());
        $queryBuilder->select('*')->from($table);

        $uid = (int)$data['uid'];
        $languageId = (int)($data['languageId'] ?? 0);
        if ($table === TableNames::PAGES && $languageId > 0) {
            $queryBuilder->where(
                $queryBuilder->expr()->eq(
                    $GLOBALS['TCA'][TableNames::PAGES]['ctrl']['transOrigPointerField'],
                    $queryBuilder->createNamedParameter($uid, Connection::PARAM_INT)
                ),
                $queryBuilder->expr()->eq(
                    $GLOBALS['TCA'][TableNames::PAGES]['ctrl']['languageField'],
                    $queryBuilder->createNamedParameter($languageId, Connection::PARAM_INT)
                ),
            );
        } else {
            $queryBuilder->where(
                $queryBuilder->expr()->eq('uid', $queryBuilder->createNamedParameter($uid, Connection::PARAM_INT))
            );
        }

        $record = $queryBuilder->executeQuery()->fetchAssociative();
        if ($record === false) {
            return null;
        }

        $record = WorkspaceUtility::overlayRecord($table, $record);
        if ($record === null || ($table === TableNames::PAGES && (int)$record['tx_yoastseo_disable_analysis'] === 1)) {
            return null;
        }
        return $record;
    }

    protected function columnsExist(Connection $connection, string $table): bool
    {
        $schemaManager = $connection->createSchemaManager();
        $columns = $schemaManager->listTableColumns($table);
        return isset($columns['tx_yoastseo_score_readability'], $columns['tx_yoastseo_score_seo']);
    }
}
