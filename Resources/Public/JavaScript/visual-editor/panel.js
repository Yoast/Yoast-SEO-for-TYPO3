import { getResult } from "@yoast/yoast-seo-for-typo3/helpers/results.js";
import store from "@yoast/yoast-seo-for-typo3/store.js";
import YoastConfiguration from "@yoast/yoast-seo-for-typo3/yoast-configuration.js";
export const TOGGLE_SELECTOR = "[data-yoast-visual-editor-toggle]";
const PANEL_STATE_KEY = "yoast-seo-visual-editor-panel";
const PANEL_WIDTH = "400px";
const TITLES = {
    seo: "SEO",
    readability: "Readability",
    inclusiveLanguage: "Inclusive language",
};
const scoreIcon = (type) => `<yoast-status-icon class="yoast-seo-score-bar--analysis yoast-seo-page" result-type="${type}" text="true"></yoast-status-icon>`;
const resultCard = (type) => `<div class="card mb-3" data-yoast-card="${type}">
  <div class="card-header"><h3 class="card-title m-0">${TITLES[type]}</h3></div>
  <div class="card-body"><yoast-analysis-result result-type="${type}" marks-button-status="enabled"></yoast-analysis-result></div>
</div>`;
/**
 * The analysis panel next to the editor iframe, toggled by the doc header button.
 * Reads the stored configuration, so create it after yoastPlugin.initialize().
 */
export default class Panel {
    constructor(iframe) {
        this.iframe = iframe;
        this.element = this.render();
        this.hideEmptyInclusiveLanguage();
        this.showLoadingWithoutAnalysis();
        this.setOpen(this.readState() === "open");
        // Delegated, because the visual editor replaces the doc header on navigation
        document.addEventListener("click", (event) => {
            if (event.target.closest?.(TOGGLE_SELECTOR)) {
                this.setOpen(this.element.hidden);
            }
        });
    }
    render() {
        const types = ["seo", "readability"];
        if (YoastConfiguration.isInclusiveLanguageEnabled()) {
            types.push("inclusiveLanguage");
        }
        const panel = document.createElement("aside");
        panel.className = "yoast-seo yoast-visual-editor-panel";
        panel.innerHTML =
            `<div class="yoast-seo-score-bar mb-3">${types.map(scoreIcon).join("")}</div>` +
                types.map(resultCard).join("");
        document.body.append(panel);
        return panel;
    }
    hideEmptyInclusiveLanguage() {
        const card = this.element.querySelector('[data-yoast-card="inclusiveLanguage"]');
        if (!card)
            return;
        card.hidden = true;
        store.subscribe((state) => {
            card.hidden = !(state.analysis &&
                getResult(state.analysis, "inclusiveLanguage", null)?.results.some((item) => item.text));
        });
    }
    // The components render their loading state without results, e.g. after navigating to another page
    showLoadingWithoutAnalysis() {
        store.subscribe((state) => {
            if (state.analysis)
                return;
            this.element
                .querySelectorAll("yoast-analysis-result")
                // r2wc ignores a removed attribute
                .forEach((element) => element.setAttribute("analysis", "null"));
            this.element
                .querySelectorAll("yoast-status-icon")
                .forEach((element) => element.setAttribute("analysis-done", "false"));
        });
    }
    /**
     * Re-applies the state to a doc header the visual editor swapped in; hidden
     * when the new page has no toggle, i.e. no analysis
     */
    sync() {
        const available = document.querySelector(TOGGLE_SELECTOR) !== null;
        this.setOpen(available && this.readState() === "open", available);
    }
    setOpen(open, persist = true) {
        this.element.hidden = !open;
        if (!open) {
            // Marks of a closed panel could not be switched off anymore
            document.dispatchEvent(new CustomEvent("yoast-marker-change", { detail: { active: false } }));
        }
        // Align with the editor area, below the doc header's button row
        this.element.style.top =
            (this.iframe?.parentElement?.getBoundingClientRect().top ?? 0) + "px";
        // Shrink the editor next to the panel instead of covering it
        if (this.iframe?.parentElement) {
            this.iframe.parentElement.style.marginRight = open ? PANEL_WIDTH : "";
        }
        const toggle = document.querySelector(TOGGLE_SELECTOR);
        toggle?.classList.toggle("active", open);
        toggle?.setAttribute("aria-pressed", String(open));
        if (persist)
            this.writeState(open ? "open" : "closed");
    }
    readState() {
        try {
            return window.sessionStorage.getItem(PANEL_STATE_KEY);
        }
        catch {
            return null;
        }
    }
    writeState(state) {
        try {
            window.sessionStorage.setItem(PANEL_STATE_KEY, state);
        }
        catch {
            // Storage unavailable; the panel just starts closed next time
        }
    }
}
