import { YoastAnalysis, YoastContent, YoastKeyphrase } from ".";
import { RequestError } from "./request-error";
export type State = {
    siteName: string;
    focusKeyphrase: YoastKeyphrase | null;
    content?: YoastContent | undefined;
    analysis?: YoastAnalysis | undefined;
    error?: RequestError["error"] | null;
};
