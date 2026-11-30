import { RequestError, State } from "@yoast/yoast-seo-for-typo3/types/yoast";
export default class SnippetPreview {
    private previewElement;
    private contentState;
    init(): void;
    private getElement;
    updatePreview(state: State): void;
    setAttributesToErrorState(error: RequestError["error"]): void;
}
