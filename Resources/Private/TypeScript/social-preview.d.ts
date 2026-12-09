import { YoastFields } from "@yoast/yoast-seo-for-typo3/types/yoast";
declare const SOCIAL_CONFIG: {
    readonly facebook: {
        readonly tagName: "yoast-facebook-preview";
        readonly fieldKey: "og_image";
        readonly containerKey: "ogImageContainer";
    };
    readonly twitter: {
        readonly tagName: "yoast-twitter-preview";
        readonly fieldKey: "twitter_image";
        readonly containerKey: "twitterImageContainer";
    };
};
type SocialType = keyof typeof SOCIAL_CONFIG;
interface PreviewHTMLElement extends HTMLElement {
    onImageClick?: (previewElement: HTMLElement) => void;
}
export default abstract class SocialPreview {
    private previewElement;
    private observer;
    private debounceTimer;
    protected socialType: SocialType;
    protected isInitialized: boolean;
    protected setSocialType(type: SocialType): void;
    protected getElement(): PreviewHTMLElement | null;
    protected registerFieldSelectors(selectors: Partial<Record<keyof YoastFields, string>>): void;
    protected initializeElement(): void;
    private setupImageClickAction;
    private setupFileObserver;
    protected triggerFileBrowser(): void;
    protected debouncedSyncImage(): void;
    protected syncImageToPreview(): void;
    private getFileContainerSelector;
    destroy(): void;
    private disconnectObserver;
}
export {};
