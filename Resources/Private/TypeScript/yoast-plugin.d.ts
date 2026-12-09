import "@yoast/yoast-seo-for-typo3/dist/webcomponents.js";
import { YoastConfig } from "@yoast/yoast-seo-for-typo3/types/yoast";
declare class YoastPlugin {
    private requestId;
    initialize(configuration: YoastConfig, getBody?: () => Promise<string>): void;
    reload(configuration: YoastConfig, getBody?: () => Promise<string>): void;
    private initializeState;
    private previewRequest;
    private saveScores;
    private saveProminentWords;
}
declare const _default: YoastPlugin;
export default _default;
