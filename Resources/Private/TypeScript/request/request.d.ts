export default class Request {
    private readonly _resolve;
    private readonly _reject;
    private readonly _data;
    constructor(resolve: any, reject: any, data?: {});
    resolve(payload?: object): void;
    reject(payload?: {}): void;
}
