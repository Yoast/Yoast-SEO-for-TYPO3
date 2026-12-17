<?php

/**
 * This file is part of the "yoast_seo" extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

declare(strict_types=1);

return [
    'ctrl' => [
        'title' => 'Test item',
        'label' => 'title',
        'tstamp' => 'tstamp',
        'crdate' => 'crdate',
        'delete' => 'deleted',
        'languageField' => 'sys_language_uid',
        'transOrigPointerField' => 'l10n_parent',
        'transOrigDiffSourceField' => 'l10n_diffsource',
        'versioningWS' => true,
        'enablecolumns' => [
            'disabled' => 'hidden',
            'starttime' => 'starttime',
            'endtime' => 'endtime',
            'fe_group' => 'fe_group',
        ],
    ],
    'columns' => [
        'sys_language_uid' => [
            'config' => ['type' => 'language'],
        ],
        'l10n_parent' => [
            'config' => [
                'type' => 'select',
                'renderType' => 'selectSingle',
                'items' => [['label' => '', 'value' => 0]],
                'foreign_table' => 'tx_testrecords_item',
                'default' => 0,
            ],
        ],
        'l10n_diffsource' => [
            'config' => ['type' => 'passthrough'],
        ],
        'hidden' => [
            'config' => ['type' => 'check'],
        ],
        'starttime' => [
            'config' => ['type' => 'datetime', 'default' => 0],
        ],
        'endtime' => [
            'config' => ['type' => 'datetime', 'default' => 0],
        ],
        'fe_group' => [
            'config' => [
                'type' => 'select',
                'renderType' => 'selectMultipleSideBySide',
                'foreign_table' => 'fe_groups',
            ],
        ],
        'title' => [
            'config' => ['type' => 'input'],
        ],
    ],
    'types' => [
        '0' => ['showitem' => 'title, sys_language_uid, l10n_parent, hidden'],
    ],
];
