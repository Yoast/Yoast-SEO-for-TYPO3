<?php

/**
 * This file is part of the "yoast_seo" extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

declare(strict_types=1);

namespace YoastSeoForTypo3\YoastSeo\Tests\Functional;

use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Context\WorkspaceAspect;
use TYPO3\CMS\Core\Core\SystemEnvironmentBuilder;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Core\Http\Uri;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

abstract class AbstractFunctionalTestCase extends FunctionalTestCase
{
    protected array $testExtensionsToLoad = [
        'typo3conf/ext/yoast_seo',
        'typo3conf/ext/frontend_request',
    ];

    protected array $coreExtensionsToLoad = [
        'seo',
    ];

    protected function setUpBackendRequest(): void
    {
        $GLOBALS['LANG'] = $this->getContainer()->get(LanguageServiceFactory::class)->create('default');

        $request = new ServerRequest();
        $request = $request->withAttribute('applicationType', SystemEnvironmentBuilder::REQUESTTYPE_BE);
        $GLOBALS['TYPO3_REQUEST'] = $request->withUri(new Uri('http://localhost/'));
    }

    protected function switchToWorkspace(int $workspaceId): void
    {
        $GLOBALS['BE_USER']->setWorkspace($workspaceId);
        self::assertSame($workspaceId, $GLOBALS['BE_USER']->workspace);
        GeneralUtility::makeInstance(Context::class)->setAspect('workspace', new WorkspaceAspect($workspaceId));
    }

    protected function publishWorkspaceVersion(string $table, int $liveUid): void
    {
        $version = BackendUtility::getWorkspaceVersionOfRecord($GLOBALS['BE_USER']->workspace, $table, $liveUid, 'uid');
        self::assertIsArray($version);

        $dataHandler = GeneralUtility::makeInstance(DataHandler::class);
        $dataHandler->start([], [
            $table => [
                $liveUid => ['version' => ['action' => 'publish', 'swapWith' => (int)$version['uid']]],
            ],
        ]);
        $dataHandler->process_cmdmap();
        self::assertSame([], $dataHandler->errorLog);
    }
}
