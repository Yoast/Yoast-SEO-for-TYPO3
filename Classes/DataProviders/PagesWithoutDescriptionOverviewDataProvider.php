<?php

/**
 * This file is part of the "yoast_seo" extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

declare(strict_types=1);

namespace YoastSeoForTypo3\YoastSeo\DataProviders;

use Doctrine\DBAL\Result;
use YoastSeoForTypo3\YoastSeo\Constants\TableNames;
use YoastSeoForTypo3\YoastSeo\Utility\YoastUtility;

class PagesWithoutDescriptionOverviewDataProvider extends AbstractOverviewDataProvider
{
    public function getKey(): string
    {
        return 'withoutDescription';
    }

    public function getLabel(): string
    {
        return 'LLL:EXT:yoast_seo/Resources/Private/Language/BackendModuleOverview.xlf:withoutDescription';
    }

    public function getDescription(): string
    {
        return 'LLL:EXT:yoast_seo/Resources/Private/Language/BackendModuleOverview.xlf:withoutDescription.description';
    }

    public function getLink(): ?string
    {
        return 'https://yoa.st/typo3-meta-description';
    }

    public function getResults(array $pageIds = []): ?Result
    {
        $queryBuilder = $this->createQueryBuilder();

        $constraints = [
            $queryBuilder->expr()->or(
                $queryBuilder->expr()->eq('description', $queryBuilder->createNamedParameter('')),
                $queryBuilder->expr()->isNull('description')
            ),
            $queryBuilder->expr()->in('doktype', YoastUtility::getAllowedDoktypes()),
            $queryBuilder->expr()->eq('tx_yoastseo_hide_snippet_preview', 0),
            $queryBuilder->expr()->eq('sys_language_uid', $this->dataProviderRequest->getLanguage()),
        ];

        if (count($pageIds) > 0) {
            $constraints[] = $this->createPageIdsConstraint($queryBuilder, $pageIds);
        }

        return $queryBuilder->select(...self::PAGES_FIELDS)
            ->addSelect('description', 'tx_yoastseo_hide_snippet_preview')
            ->from(TableNames::PAGES)
            ->where(...$constraints)
            ->executeQuery();
    }

    protected function shouldInclude(array $page): bool
    {
        return (string)$page['description'] === ''
            && in_array((int)$page['doktype'], YoastUtility::getAllowedDoktypes(), true)
            && (int)$page['tx_yoastseo_hide_snippet_preview'] === 0;
    }
}
