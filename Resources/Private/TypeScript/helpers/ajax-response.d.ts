export declare class AjaxResponse {
    readonly response: Response;
    private resolvedBody;
    constructor(response: Response);
    resolve<T>(expectedType?: string): Promise<string | any>;
    raw(): Response;
}
