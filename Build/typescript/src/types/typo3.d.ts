// Temporary fix for missing type definitions for TYPO3 modules.
declare module "@typo3/core/ajax/ajax-request.js" {
  let TYPO3: any
  export default TYPO3
}

declare module "@typo3/core/document-service.js" {
  let TYPO3: any
  export default TYPO3
}

declare module "@typo3/core/event/regular-event.js" {
  let TYPO3: any
  export default TYPO3
}

declare module "@typo3/backend/modal.js" {
  let TYPO3: any
  export default TYPO3
}

declare module "@typo3/core/event/debounce-event.js" {
  let TYPO3: any
  export default TYPO3
}

declare module "@typo3/visual-editor/Shared/iframe-messaging.js" {
  export function onMessage(
    command: string,
    callback: (detail: any) => void
  ): () => void
  export function onMessageDebounced(
    command: string,
    callback: (detail: any) => void,
    delay?: number
  ): () => void
}

declare module "@typo3/visual-editor/Shared/local-stores.js" {
  export const showHiddenActive: EventTarget & { get(): boolean }
}
