import { PaperAttributes } from "@yoast/yoast-seo-for-typo3/types/yoast";
export default class Paper {
    private _text;
    private _attributes;
    constructor(text: string, attributes: PaperAttributes);
    serialize(): {
        keyword?: string;
        synonyms?: string;
        title?: string;
        titleWidth?: number;
        description?: string;
        slug?: string;
        favicon?: string;
        locale?: string;
        _parseClass: string;
        text: string;
    };
}
