import { MappedResults, YoastAnalysis, YoastAnalysisResult, YoastAnalysisResultItem } from "@yoast/yoast-seo-for-typo3/types/yoast";
export declare function scoreToRating(score: number): string;
export declare function getResult(analysis: YoastAnalysis, resultType: string, resultSubtype: string | null): YoastAnalysisResult | undefined;
export declare function getScoreFromResult(analysis: YoastAnalysis, resultType: string, resultSubtype: string | null): string;
export declare function mapResults(results?: YoastAnalysisResultItem[], keywordKey?: string): MappedResults;
