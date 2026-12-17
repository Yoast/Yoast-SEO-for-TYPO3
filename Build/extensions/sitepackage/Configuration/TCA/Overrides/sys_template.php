<?php

/**
 * This file is part of the "yoast_seo" extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;

defined('TYPO3') || die;

// v12 only: v13+ load the TypoScript through the site set
ExtensionManagementUtility::addStaticFile('sitepackage', 'Configuration/TypoScript/', 'Sitepackage');
