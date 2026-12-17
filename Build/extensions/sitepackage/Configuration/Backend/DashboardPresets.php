<?php

/**
 * This file is part of the "yoast_seo" extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

return [
    'yoast' => [
        'title' => 'Yoast SEO',
        'description' => 'Yoast SEO widgets',
        'iconIdentifier' => 'content-dashboard',
        'defaultWidgets' => ['yoastseo-orphanedContent', 't3information', 'sysLogErrors'],
        'showInWizard' => true,
    ],
];
