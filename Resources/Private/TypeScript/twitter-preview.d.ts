import SocialPreview from "@yoast/yoast-seo-for-typo3/social-preview.js";
import { YoastFields } from "@yoast/yoast-seo-for-typo3/types/yoast";
import "@yoast/yoast-seo-for-typo3/dist/webcomponents.js";
type TwitterPreviewConfig = {
    fieldSelectors: Partial<Record<keyof YoastFields, string>>;
};
declare class TwitterPreview extends SocialPreview {
    initialize(configuration: TwitterPreviewConfig): Promise<void>;
    private setupListeners;
    private syncPreview;
    private getData;
}
declare const _default: TwitterPreview;
export default _default;
