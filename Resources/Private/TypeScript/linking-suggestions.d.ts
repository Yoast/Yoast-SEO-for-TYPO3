import "@yoast/yoast-seo-for-typo3/dist/webcomponents.js";
type LinkingSuggestionsConfig = {
    urls: {
        workerUrl: string;
        linkingSuggestions: string;
    };
    locale: string;
    languageId: number;
    currentPage: number;
    supportedLanguages: string[];
};
declare class LinkingSuggestions {
    private configuration;
    private updateInterval;
    private cachedContent;
    initialize(configuration: LinkingSuggestionsConfig): void;
    private checkSuggestions;
    private getLinkingSuggestions;
    private getCkeditorContent;
}
declare const _default: LinkingSuggestions;
export default _default;
