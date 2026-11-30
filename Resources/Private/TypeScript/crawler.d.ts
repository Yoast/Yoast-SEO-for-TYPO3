type CrawlerConfig = {
    urls: {
        workerUrl: string;
        determinePages: string;
        indexPages: string;
        prominentWords: string;
    };
    supportedLanguages: string[];
};
declare class Crawler {
    private configuration;
    private progressCache;
    initialize(configuration: CrawlerConfig): void;
    private attachIndexButtonHandlers;
    private handleStartIndex;
    private runIndex;
    private process;
    private processRelevantWords;
    private updateProgressBar;
    private showError;
    private showPageAmount;
    private showSuccess;
    private toggleButtons;
    private removeSavedProgress;
    private getProgressContainer;
    private postRequest;
}
declare const _default: Crawler;
export default _default;
