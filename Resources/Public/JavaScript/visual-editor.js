import { onMessage } from "@typo3/visual-editor/Shared/iframe-messaging.js";
import { showHiddenActive } from "@typo3/visual-editor/Shared/local-stores.js";
import analysis from "@yoast/yoast-seo-for-typo3/analysis.js";
import { getResult } from "@yoast/yoast-seo-for-typo3/helpers/results.js";
import store from "@yoast/yoast-seo-for-typo3/store.js";
import { extractBody } from "@yoast/yoast-seo-for-typo3/visual-editor/content.js";
import Highlighter from "@yoast/yoast-seo-for-typo3/visual-editor/highlight.js";
import Panel, { TOGGLE_SELECTOR, } from "@yoast/yoast-seo-for-typo3/visual-editor/panel.js";
import yoastPlugin from "@yoast/yoast-seo-for-typo3/yoast-plugin.js";
/**
 * Shows the analysis inside the EXT:visual_editor module, re-analyses the
 * iframe content while editing and highlights the marks of the selected assessment.
 */
class VisualEditor {
    constructor() {
        this.iframe = null;
        this.panel = null;
        this.highlighter = null;
        this.pageId = 0;
        this.languageId = 0;
        this.activeMarkerId = null;
        this.lastAnalysis = null;
    }
    initialize(configuration) {
        this.iframe = document.querySelector("iframe.visual-editor-iframe");
        // Initialise first: the panel reads the stored configuration
        yoastPlugin.initialize(configuration, this.bodyLoader());
        this.panel = new Panel(this.iframe);
        if (!this.iframe)
            return;
        this.highlighter = new Highlighter(this.iframe);
        this.pageId = Number(configuration.requestData.pageId);
        this.languageId = Number(configuration.requestData.languageId);
        onMessage("pageChanged", (detail) => this.onPageChanged(detail));
        // Also sent when the iframe (re)loads, e.g. after a save
        onMessage("updateEditorState", () => this.scheduleRefresh());
        // Delayed so the iframe has toggled .ve-hidden
        showHiddenActive.addEventListener("change", () => this.scheduleRefresh());
        document.addEventListener("yoast-marker-change", (event) => this.onMarkerChange(event.detail));
        store.subscribe((state) => this.onStateChange(state));
    }
    bodyLoader() {
        if (!this.iframe)
            return undefined;
        return async () => extractBody(await this.loadedDocument());
    }
    async onPageChanged(detail) {
        const pageId = Number(detail?.pageId);
        const languageId = Number(detail?.languageId);
        if (pageId === this.pageId && languageId === this.languageId)
            return;
        this.pageId = pageId;
        this.languageId = languageId;
        this.activeMarkerId = null;
        await this.docHeaderSwapped();
        this.panel?.sync();
        const configuration = document.querySelector(TOGGLE_SELECTOR)?.dataset["yoastConfiguration"];
        if (configuration) {
            yoastPlugin.reload(JSON.parse(configuration), this.bodyLoader());
        }
    }
    onMarkerChange({ id, active }) {
        this.activeMarkerId = active ? id : null;
        this.highlight(true);
    }
    onStateChange(state) {
        if (state.analysis && state.analysis !== this.lastAnalysis) {
            this.lastAnalysis = state.analysis;
            this.highlight(false);
        }
    }
    scheduleRefresh() {
        window.clearTimeout(this.refreshTimeout);
        this.refreshTimeout = window.setTimeout(() => this.refresh(), 800);
    }
    async refresh() {
        const doc = this.iframe?.contentDocument;
        // The initial analysis still needs the title, URL etc. from the frontend request
        if (!doc || !store.getState().content)
            return;
        store.updateContent({ body: extractBody(doc) });
        await analysis.refresh();
    }
    // The visual editor fetches the module for the new page and replaces the doc header with its one
    docHeaderSwapped() {
        const parent = document.querySelector(".module-docheader")?.parentNode;
        if (!parent)
            return Promise.resolve();
        return new Promise((resolve) => {
            const observer = new MutationObserver(() => {
                observer.disconnect();
                resolve();
            });
            observer.observe(parent, { childList: true });
        });
    }
    loadedDocument() {
        const iframe = this.iframe;
        const doc = iframe.contentDocument;
        if (doc?.readyState === "complete" && doc.URL !== "about:blank") {
            return Promise.resolve(doc);
        }
        return new Promise((resolve) => iframe.addEventListener("load", () => resolve(iframe.contentDocument), {
            once: true,
        }));
    }
    highlight(scrollIntoView) {
        this.highlighter?.highlight(this.activeMarkerId === null
            ? null
            : this.findResult(this.activeMarkerId), store.getState().content?.body ?? "", scrollIntoView);
    }
    findResult(id) {
        const state = store.getState();
        if (!state.analysis)
            return null;
        for (const [type, subtype] of [
            ["seo", ""],
            ["readability", null],
            ["inclusiveLanguage", null],
        ]) {
            const result = getResult(state.analysis, type, subtype)?.results.find((item) => item.identifier === id);
            if (result)
                return result;
        }
        return null;
    }
}
export default new VisualEditor();
