<?php

/**
 * This file is part of the "yoast_seo" extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

declare(strict_types=1);

namespace YoastSeoForTypo3\YoastSeo\EventListener;

use TYPO3\CMS\Backend\Module\ModuleData;
use TYPO3\CMS\Backend\Module\ModuleInterface;
use TYPO3\CMS\Backend\Template\Components\ButtonBar;
use TYPO3\CMS\Backend\Template\Components\Buttons\GenericButton;
use TYPO3\CMS\Backend\Template\Components\ModifyButtonBarEvent;
use TYPO3\CMS\Core\Imaging\IconFactory;
use TYPO3\CMS\Core\Imaging\IconSize;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use YoastSeoForTypo3\YoastSeo\Dto\RequestData;
use YoastSeoForTypo3\YoastSeo\Service\PageLayoutHeader\PageDataService;
use YoastSeoForTypo3\YoastSeo\Service\PageLayoutHeader\VisibilityChecker;
use YoastSeoForTypo3\YoastSeo\Service\SnippetPreview\SnippetPreviewConfigurationBuilder;
use YoastSeoForTypo3\YoastSeo\Service\SnippetPreviewService;

/**
 * Adds the Yoast SEO analysis panel to the EXT:visual_editor page module.
 */
class VisualEditorButtonBarListener
{
    private const VISUAL_EDITOR_MODULE = 'web_edit';

    private bool $isInitialized = false;

    public function __construct(
        protected SnippetPreviewService $snippetPreviewService,
        protected SnippetPreviewConfigurationBuilder $snippetPreviewConfigurationBuilder,
        protected VisibilityChecker $visibilityChecker,
        protected PageDataService $pageDataService,
        protected IconFactory $iconFactory,
    ) {}

    public function __invoke(ModifyButtonBarEvent $event): void
    {
        $request = $event->getRequest();
        $module = $request->getAttribute('module');
        if (!$module instanceof ModuleInterface || $module->getIdentifier() !== self::VISUAL_EDITOR_MODULE) {
            return;
        }

        $pageId = (int)($request->getQueryParams()['id'] ?? 0);
        $moduleData = $request->getAttribute('moduleData');
        // The visual editor can show several languages side by side; the panel analyses the first one
        $languageId = $moduleData instanceof ModuleData ? (int)($moduleData->get('languages')[0] ?? 0) : 0;
        $currentPage = $this->pageDataService->getCurrentPage($pageId, $languageId);
        if (!is_array($currentPage)
            || !$this->visibilityChecker->shouldShowHeader($pageId, $currentPage)
            || !$this->visibilityChecker->isAnalysisEnabled($currentPage)
        ) {
            return;
        }

        $requestData = new RequestData($pageId, $languageId);
        $additionalConfiguration = $this->snippetPreviewConfigurationBuilder->buildConfigurationForPage($pageId, $currentPage, $languageId);
        if (!$this->isInitialized) {
            $this->isInitialized = true;
            $this->snippetPreviewService->buildSnippetPreview(
                $requestData,
                $currentPage,
                $additionalConfiguration,
                '@yoast/yoast-seo-for-typo3/visual-editor.js',
            );
        }

        $buttons = $event->getButtons();
        $buttons[ButtonBar::BUTTON_POSITION_RIGHT][0][] = GeneralUtility::makeInstance(GenericButton::class)
            ->setTag('button')
            ->setLabel('Yoast SEO')
            ->setTitle('Yoast SEO')
            ->setIcon($this->iconFactory->getIcon('extension-yoast', IconSize::SMALL))
            ->setAttributes([
                'data-yoast-visual-editor-toggle' => 'true',
                // On navigation the visual editor only swaps in the new doc header, so the new page's configuration travels with it
                'data-yoast-configuration' => json_encode(
                    $this->snippetPreviewService->getConfiguration($requestData, $currentPage, $additionalConfiguration),
                    JSON_THROW_ON_ERROR
                ),
            ])
            ->setShowLabelText(true);
        $event->setButtons($buttons);
    }
}
