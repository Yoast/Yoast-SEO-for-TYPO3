import FrontendRequest from "@maxserv/frontend-request/frontend-request.js"
import AjaxRequest from "@typo3/core/ajax/ajax-request.js"
import DocumentService from "@typo3/core/document-service.js"
import analysis from "@yoast/yoast-seo-for-typo3/analysis.js"
import store from "@yoast/yoast-seo-for-typo3/store.js"
import YoastConfiguration from "@yoast/yoast-seo-for-typo3/yoast-configuration.js"

// Importing web components to ensure they are registered and can be used in the DOM.
// @ts-ignore-next-line
import "@yoast/yoast-seo-for-typo3/dist/webcomponents.js"

import AnalysisResult from "@yoast/yoast-seo-for-typo3/analysis-result.js"
import FocusKeyphrase from "@yoast/yoast-seo-for-typo3/focus-keyphrase.js"
import { AjaxResponse } from "@yoast/yoast-seo-for-typo3/helpers/ajax-response.js"
import { saveProminentWords } from "@yoast/yoast-seo-for-typo3/helpers/prominent-words.js"
import {
  getScoreFromResult,
  scoreToRating,
} from "@yoast/yoast-seo-for-typo3/helpers/results.js"
import SnippetPreview from "@yoast/yoast-seo-for-typo3/snippet-preview.js"
import StatusIcon from "@yoast/yoast-seo-for-typo3/status-icon.js"
import {
  RequestError,
  State,
  YoastConfig,
  YoastContent,
  YoastKeyphrase,
  YoastLinkingSuggestions,
  YoastRequestData,
} from "@yoast/yoast-seo-for-typo3/types/yoast"

class YoastPlugin {
  /**
   * @param getBody Replaces the body of the frontend response, for when the page
   *                being edited differs from what the frontend renders
   */
  public initialize(
    configuration: YoastConfig,
    getBody?: () => Promise<string>
  ): void {
    YoastConfiguration.setFromInitialization(configuration)
    this.initializeState()

    new FocusKeyphrase().init()
    new SnippetPreview().init()
    if (YoastConfiguration.isAnalysisEnabled()) {
      new StatusIcon().init()
      new AnalysisResult().init()
    }

    DocumentService.ready().then(() => {
      this.previewRequest(configuration.requestData, getBody)
    })
  }

  /**
   * Switches the already initialised UI to another record, e.g. when a page is
   * navigated in place
   */
  public reload(
    configuration: YoastConfig,
    getBody?: () => Promise<string>
  ): void {
    YoastConfiguration.setFromInitialization(configuration)
    // Clear the old record, so nothing analyses or shows it while the new one loads
    store.setState({ content: undefined, analysis: undefined })
    this.initializeState()
    this.previewRequest(configuration.requestData, getBody)
  }

  private initializeState(): void {
    let initialState: Partial<State> = {
      siteName: YoastConfiguration.getData("websiteTitle") as string,
    }
    if (YoastConfiguration.getFocusKeyphrase() !== null) {
      initialState.focusKeyphrase =
        YoastConfiguration.getFocusKeyphrase() as YoastKeyphrase
    }
    store.setState(initialState)
  }

  private async previewRequest(
    requestData: YoastRequestData,
    getBody?: () => Promise<string>
  ): Promise<void> {
    FrontendRequest.request(requestData)
      .then(async (response: AjaxResponse) => {
        const data = await response.resolve<YoastContent | RequestError>()
        if ("error" in data) {
          store.setState({
            error: data.error,
          })
          return
        }
        if (getBody) data.body = await getBody()
        store.setState({ content: data })
        if (!YoastConfiguration.isAnalysisEnabled()) {
          return
        }
        await analysis.refresh()
        this.saveScores()
        this.saveProminentWords()
      })
      .catch(() => {
        store.setState({
          error: {
            reason: "Unknown",
            url: requestData.pageId.toString(),
            statusCode: 0,
          },
        })
      })
  }

  private saveScores(): void {
    if (!store.getState().analysis) return
    const analysis = store.getState().analysis
    const readabilityScore = getScoreFromResult(analysis!, "readability", null)
    const seoScore = getScoreFromResult(analysis!, "seo", "")

    new AjaxRequest(YoastConfiguration.getUrl("saveScores")).post(
      {
        table: YoastConfiguration.getData("table") as string,
        uid: YoastConfiguration.getData("uid") as number,
        languageId: YoastConfiguration.getData("languageId") as number,
        readabilityScore: scoreToRating(parseFloat(readabilityScore)),
        seoScore: scoreToRating(parseFloat(seoScore)),
      },
      { headers: { "Content-Type": "application/json" } }
    )
  }

  private saveProminentWords(): void {
    if (!store.getState().content) return
    analysis
      .runResearch<YoastLinkingSuggestions>(
        "getProminentWordsForInternalLinking"
      )
      .then((response) => {
        saveProminentWords(
          YoastConfiguration.getUrl("prominentWords") as string,
          YoastConfiguration.getData("table") as string,
          YoastConfiguration.getData("uid") as string,
          YoastConfiguration.getData("languageId") as string,
          response.result
        )
      })
  }
}

export default new YoastPlugin()
