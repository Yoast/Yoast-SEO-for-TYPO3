import { searchSections, SKIPPED_ELEMENTS, } from "@yoast/yoast-seo-for-typo3/visual-editor/content.js";
const HIGHLIGHT_NAME = "yoast-mark";
const HIGHLIGHT_CSS = `::highlight(${HIGHLIGHT_NAME}) { background-color: #e1bee7; }`;
// Characters editors insert that are invisible and absent from the analysed text
const INVISIBLE_CHARACTERS = /[­​⁠﻿]/;
// Outlined with a stylesheet so the editable content itself stays untouched.
// Drawn inside the image: wrappers such as CKEditor's figure clip anything outside it
const imageOutlineCss = (selector) => `${selector} { outline: 6px solid #a4286a !important; outline-offset: -6px !important; }`;
/**
 * Highlights the marks of the result with the CSS Custom Highlight API, which
 * leaves the DOM (and thereby the content that is saved) untouched.
 * `body` is the analysed HTML that position-based marks point into.
 */
export default class Highlighter {
    constructor(iframe) {
        this.iframe = iframe;
    }
    highlight(result, body, scrollIntoView) {
        const doc = this.iframe.contentDocument;
        const win = this.iframe.contentWindow;
        if (!doc || !win)
            return;
        if (!win.CSS?.highlights) {
            console.warn("yoast-seo: CSS Custom Highlight API is not supported");
            return;
        }
        win.CSS.highlights.delete(HIGHLIGHT_NAME);
        const images = (result?.flaggedItems ?? [])
            .map((src) => `img[src="${CSS.escape(String(src))}"]`)
            .join(", ");
        const roots = this.setHighlightStyles(doc, HIGHLIGHT_CSS + (images ? imageOutlineCss(images) : ""));
        if (!result)
            return;
        const ranges = this.createRanges(doc, result.marks ?? [], body);
        if (ranges.length > 0) {
            win.CSS.highlights.set(HIGHLIGHT_NAME, new win.Highlight(...ranges));
        }
        if (!scrollIntoView)
            return;
        this.scrollToFirst([
            ...ranges.map((range) => range.startContainer.parentElement),
            ...(images
                ? roots.flatMap((root) => [...root.querySelectorAll(images)])
                : []),
        ], win);
    }
    // Skips copies in hidden or fixed chrome such as menus, which cannot be scrolled to
    scrollToFirst(elements, win) {
        elements
            .find((element) => element && this.canScrollTo(element, win))
            ?.scrollIntoView({ block: "center", behavior: "smooth" });
    }
    // Document styles do not cross shadow boundaries, so every shadow root gets a copy
    setHighlightStyles(doc, css) {
        const shadowRoots = [...doc.querySelectorAll("ve-editable-text")]
            .map((element) => element.shadowRoot)
            .filter((root) => root !== null);
        for (const root of [doc.head, ...shadowRoots]) {
            let style = root.querySelector("style[data-yoast-mark]");
            if (!style) {
                style = doc.createElement("style");
                style.dataset["yoastMark"] = "";
                root.append(style);
            }
            style.textContent = css;
        }
        return [doc, ...shadowRoots];
    }
    createRanges(doc, marks, body) {
        const index = this.indexText(doc.body, searchSections(doc.body));
        const ranges = [];
        for (const mark of marks) {
            const { text, segments } = this.parseMarked(mark.marked ||
                mark.original ||
                // Position-based marks only carry offsets into the analysed HTML
                body.slice(mark.position?.startOffset ?? 0, mark.position?.endOffset ?? 0));
            if (text === "")
                continue;
            for (let at = index.text.indexOf(text); at !== -1; at = index.text.indexOf(text, at + text.length)) {
                for (const { start, end } of segments) {
                    const first = index.positions[at + start];
                    const last = index.positions[at + end - 1];
                    const range = doc.createRange();
                    range.setStart(first.node, first.offset);
                    range.setEnd(last.node, last.offset + 1);
                    ranges.push(range);
                }
            }
        }
        return ranges;
    }
    /**
     * Flattens the visible text into one whitespace-normalised string, keeping
     * the source node and offset of every character so matches map back to DOM ranges.
     */
    indexText(root, sections = []) {
        const index = { text: "", positions: [] };
        const walk = (node, inSection) => {
            if (!inSection &&
                sections.length > 0 &&
                !sections.some((section) => section.intersectsNode(node)))
                return;
            if (node.nodeType === Node.TEXT_NODE) {
                const value = node.data;
                for (let offset = 0; offset < value.length; offset++) {
                    const char = value[offset];
                    if (INVISIBLE_CHARACTERS.test(char))
                        continue;
                    if (/\s/.test(char)) {
                        if (index.text === "" || index.text.endsWith(" "))
                            continue;
                        index.text += " ";
                    }
                    else {
                        index.text += char;
                    }
                    index.positions.push({ node: node, offset });
                }
                return;
            }
            // Nodes come from the iframe's realm, so instanceof checks against this window fail
            if (node.nodeType !== Node.ELEMENT_NODE)
                return;
            const element = node;
            // CKEditor keeps its source element hidden next to the editable copy
            if (element.matches(SKIPPED_ELEMENTS) ||
                element.style?.display === "none")
                return;
            // Plain text fields render their editable text in a shadow root
            const slot = element.localName === "ve-editable-text"
                ? element.shadowRoot?.querySelector(".slot")
                : null;
            (slot ?? element).childNodes.forEach((child) => walk(child, inSection || slot !== null));
        };
        walk(root, false);
        return index;
    }
    canScrollTo(element, win) {
        if (!element.checkVisibility({
            opacityProperty: true,
            visibilityProperty: true,
        }))
            return false;
        // scrollIntoView() does not move the page for content in a fixed element
        for (let ancestor = element; ancestor; ancestor =
            ancestor.parentElement ??
                ancestor.getRootNode().host ??
                null) {
            if (win.getComputedStyle(ancestor).position === "fixed")
                return false;
        }
        return true;
    }
    parseMarked(marked) {
        const body = new DOMParser().parseFromString(marked, "text/html").body;
        const { text, positions } = this.indexText(body);
        const length = text.trimEnd().length;
        const segments = [...body.querySelectorAll("yoastmark")]
            .map((mark) => positions
            .slice(0, length)
            .flatMap(({ node }, i) => (mark.contains(node) ? [i] : [])))
            .filter((indexes) => indexes.length > 0)
            .map((indexes) => ({
            start: indexes[0],
            end: indexes[indexes.length - 1] + 1,
        }));
        return {
            text: text.slice(0, length),
            segments: segments.length ? segments : [{ start: 0, end: length }],
        };
    }
}
