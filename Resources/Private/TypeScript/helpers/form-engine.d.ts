import { YoastFields } from "@yoast/yoast-seo-for-typo3/types/yoast";
declare class FormEngine {
    static getElements<T extends HTMLElement>(fieldName: keyof YoastFields): NodeListOf<T> | null;
    static getElement<T extends HTMLElement>(fieldName: keyof YoastFields): T | null;
    static getSelectElement(fieldName: keyof YoastFields): HTMLSelectElement | null;
    static getInputElementValue(fieldName: keyof YoastFields): string;
    static getSelectElementValue(fieldName: keyof YoastFields): string;
}
export default FormEngine;
