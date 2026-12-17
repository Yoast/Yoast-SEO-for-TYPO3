<?php

/**
 * This file is part of the "yoast_seo" extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

declare(strict_types=1);

namespace YoastSeoForTypo3\YoastSeo\Utility;

use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Database\Query\Restriction\WorkspaceRestriction;
use TYPO3\CMS\Core\Utility\GeneralUtility;

final class WorkspaceUtility
{
    /** VersionState::DELETE_PLACEHOLDER, a class constant in v12 and an enum from v13 */
    private const DELETE_PLACEHOLDER = 2;

    public static function getCurrentWorkspaceId(): int
    {
        return (int)GeneralUtility::makeInstance(Context::class)->getPropertyFromAspect('workspace', 'id', 0);
    }

    /**
     * With $includeAllVersionedRecords, constraints on versioned fields also match workspace changes;
     * resolve such a result with overlayRows().
     */
    public static function createRestriction(bool $includeAllVersionedRecords = false): WorkspaceRestriction
    {
        return GeneralUtility::makeInstance(
            WorkspaceRestriction::class,
            self::getCurrentWorkspaceId(),
            $includeAllVersionedRecords
        );
    }

    /**
     * @param array<string, mixed> $row needs at least uid and t3ver_state
     * @return array<string, mixed>|null null when the record is deleted in the current workspace
     */
    public static function overlayRecord(string $table, array $row): ?array
    {
        BackendUtility::workspaceOL($table, $row, self::getCurrentWorkspaceId());
        if (!is_array($row) || self::isDeletePlaceholder($row)) {
            return null;
        }
        return $row;
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function isDeletePlaceholder(array $row): bool
    {
        return (int)($row['t3ver_state'] ?? 0) === self::DELETE_PLACEHOLDER;
    }

    /**
     * Returns the version a DataHandler command is about to publish, null for any other command.
     *
     * @return array<string, mixed>|null
     */
    public static function getVersionToPublish(string $command, string $table, mixed $value): ?array
    {
        // "swap" is the former name of the "publish" action, still accepted by EXT:workspaces
        if ($command !== 'version' || !is_array($value) || !in_array($value['action'] ?? '', ['publish', 'swap'], true)) {
            return null;
        }
        return BackendUtility::getRecord($table, (int)($value['swapWith'] ?? 0));
    }

    /**
     * Maps versions to their live record, overlays each record once and drops records deleted in the
     * workspace. Constraints on versioned fields must be checked again on the result.
     *
     * @param array<array<string, mixed>> $rows need at least uid, t3ver_oid and t3ver_state
     * @return list<array<string, mixed>>
     */
    public static function overlayRows(string $table, array $rows): array
    {
        if (self::getCurrentWorkspaceId() === 0) {
            return array_values($rows);
        }

        $overlaid = [];
        foreach ($rows as $row) {
            $liveUid = (int)($row['t3ver_oid'] ?? 0);
            if ($liveUid > 0) {
                $row = BackendUtility::getRecord($table, $liveUid, implode(',', array_keys($row)));
                if ($row === null) {
                    continue;
                }
            }
            $uid = (int)$row['uid'];
            if (!array_key_exists($uid, $overlaid)) {
                $overlaid[$uid] = self::overlayRecord($table, $row);
            }
        }
        return array_values(array_filter($overlaid));
    }
}
