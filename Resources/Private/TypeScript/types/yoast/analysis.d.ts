export type PaperAttributes = {
    keyword?: string;
    synonyms?: string;
    title?: string;
    titleWidth?: number;
    description?: string;
    slug?: string;
    favicon?: string;
    locale?: string;
};
export type YoastMark = {
    original?: string;
    marked?: string;
    position?: {
        startOffset: number;
        endOffset: number;
    };
};
export type YoastAnalysisResultItem = {
    identifier: string;
    score: number;
    text: string;
    marks?: YoastMark[];
    flaggedItems?: (string | number)[];
};
export type YoastAnalysisResult = {
    score: number;
    results: YoastAnalysisResultItem[];
};
export type YoastAnalysis = Record<string, YoastAnalysisResult | Record<string, YoastAnalysisResult>>;
export type MappedResult = {
    score: number;
    rating: string;
    hasMarks: boolean;
    marker: YoastMark[];
    id: string;
    text: string;
    markerId: string;
};
export type MappedResults = {
    errorsResults: MappedResult[];
    problemsResults: MappedResult[];
    improvementsResults: MappedResult[];
    goodResults: MappedResult[];
    considerationsResults: MappedResult[];
};
