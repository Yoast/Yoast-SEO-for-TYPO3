import { State } from "@yoast/yoast-seo-for-typo3/types/yoast";
type Listener = (state: State) => void;
declare class Store {
    private static instance;
    private state;
    private listeners;
    private constructor();
    static getInstance(): Store;
    getState(): State;
    setState(newState: Partial<State>): void;
    updateContent(content: Partial<State["content"]>): void;
    subscribe(callback: Listener): () => void;
    private notify;
}
declare const store: Store;
export default store;
