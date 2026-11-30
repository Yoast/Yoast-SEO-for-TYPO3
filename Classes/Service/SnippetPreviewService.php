<?php

/**
 * This file is part of the "yoast_seo" extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

declare(strict_types=1);

namespace YoastSeoForTypo3\YoastSeo\Service;

use TYPO3\CMS\Core\Configuration\Features;
use TYPO3\CMS\Core\Page\JavaScriptModuleInstruction;
use TYPO3\CMS\Core\Page\PageRenderer;
use YoastSeoForTypo3\YoastSeo\Dto\RequestData;
use YoastSeoForTypo3\YoastSeo\Service\Javascript\JsonTranslationsService;
use YoastSeoForTypo3\YoastSeo\Utility\PathUtility;

class SnippetPreviewService
{
    public function __construct(
        protected UrlService $urlService,
        protected PageRenderer $pageRenderer,
        protected LocaleService $localeService,
        protected JsonTranslationsService $jsonTranslationsService,
        protected Features $features,
    ) {}

    /**
     * @param array<string, mixed> $currentData
     * @param array<string, mixed> $additionalConfiguration
     */
    public function buildSnippetPreview(
        RequestData $requestData,
        array $currentData,
        array $additionalConfiguration,
        string $javaScriptModule = '@yoast/yoast-seo-for-typo3/yoast-plugin.js',
    ): void {
        $this->pageRenderer->getJavaScriptRenderer()->addJavaScriptModuleInstruction(
            JavaScriptModuleInstruction::create($javaScriptModule)->invoke(
                'initialize',
                $this->getConfiguration($requestData, $currentData, $additionalConfiguration)
            )
        );

        $this->jsonTranslationsService->addTranslations();
        $this->pageRenderer->addCssFile('EXT:yoast_seo/Resources/Public/CSS/yoast.min.css');
    }

    /**
     * @param array<string, mixed> $currentData
     * @param array<string, mixed> $additionalConfiguration
     * @return array<string, mixed>
     */
    public function getConfiguration(
        RequestData $requestData,
        array $currentData,
        array $additionalConfiguration,
    ): array {
        $config = [
            'urls' => [
                'workerUrl' => PathUtility::getPublicPathToResources() . '/JavaScript/dist/worker.js',
                'saveScores' => $this->urlService->getSaveScoresUrl(),
                'prominentWords' => $this->urlService->getProminentWordsUrl(),
                'yoastCss' => PathUtility::getPublicPathToResources() . '/CSS/yoast.min.css',
            ],
            'analysisEnabled' => !((bool)($currentData['tx_yoastseo_disable_analysis'] ?? false)),
            'isCornerstoneContent' => (bool)($currentData['tx_yoastseo_cornerstone'] ?? false),
            'focusKeyphrase' => [
                'keyword' => (string)($currentData['tx_yoastseo_focuskeyword'] ?? ''),
                'synonyms' => (string)($currentData['tx_yoastseo_focuskeyword_synonyms'] ?? ''),
            ],
            'supportedLanguages' => $this->localeService->getSupportedLanguages(),
            'inclusiveLanguageEnabled' => $this->features->isFeatureEnabled('yoastSeoInclusiveLanguage'),
            'requestData' => $requestData->toArray(),
        ];

        return array_merge($config, $additionalConfiguration);
    }
}
