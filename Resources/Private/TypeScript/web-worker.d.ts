import Result from "@yoast/yoast-seo-for-typo3/request/result.js";
type WebworkerData = {
    type: string;
    id: number;
    payload: object;
};
declare class WebWorker {
    private static instance;
    private requestId;
    private requests;
    private worker;
    private constructor();
    static getInstance(): WebWorker;
    get(): Worker | null;
    sendRequest<T>(action: string, payload: object, data?: {}): Promise<Result<T>>;
    private send;
    set(cornerstone: boolean, locale: string): Promise<void>;
    private initializeWorker;
    handleMessage({ data: { type, id, payload } }: {
        data: WebworkerData;
    }): void;
    private createRequestId;
    private createRequestPromise;
}
declare const worker: WebWorker;
export default worker;
