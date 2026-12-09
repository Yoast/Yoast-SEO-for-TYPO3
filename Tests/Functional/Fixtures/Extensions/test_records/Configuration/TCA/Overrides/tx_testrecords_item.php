<?php

/**
 * This file is part of the "yoast_seo" extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

declare(strict_types=1);

defined('TYPO3') || die();

\YoastSeoForTypo3\YoastSeo\Utility\RecordUtility::configureForRecord('tx_testrecords_item')
    ->setGetParameters([['tx_testrecords', 'item']])
    ->setAddDescriptionField(true);
