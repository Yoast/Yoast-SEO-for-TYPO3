import SocialPreview from "@yoast/yoast-seo-for-typo3/social-preview.js";
import { YoastFields } from "@yoast/yoast-seo-for-typo3/types/yoast";
import "@yoast/yoast-seo-for-typo3/dist/webcomponents.js";
type FacebookPreviewConfig = {
    fieldSelectors: Partial<Record<keyof YoastFields, string>>;
};
declare class FacebookPreview extends SocialPreview {
    initialize(configuration: FacebookPreviewConfig): Promise<void>;
    private setupListeners;
    private getData;
    private syncPreview;
}
declare const _default: FacebookPreview;
export default _default;
