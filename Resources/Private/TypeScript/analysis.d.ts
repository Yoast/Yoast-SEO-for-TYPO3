import Result from "@yoast/yoast-seo-for-typo3/request/result";
import { YoastContent, YoastKeyphrase } from "@yoast/yoast-seo-for-typo3/types/yoast";
declare class Analysis {
    private static instance;
    private constructor();
    static getInstance(): Analysis;
    refresh(): Promise<void>;
    private configureWorker;
    private analyzePaper;
    runResearch<T>(name: string, content?: YoastContent | null, focusKeyphrase?: YoastKeyphrase | null): Promise<Result<T>>;
    private analyzeRelatedKeyphrases;
    private hasRelatedKeyphrases;
    createContent(content: Partial<YoastContent>): YoastContent;
    private createSerializedPaper;
}
declare const analysis: Analysis;
export default analysis;
