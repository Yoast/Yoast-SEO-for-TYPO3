// .ve-hidden: hidden records the visual editor hides while "Show hidden" is off
export const SKIPPED_ELEMENTS = "script, style, template, noscript, .ck-editor__top, .ck-body-wrapper, .ve-hidden";
const SEARCH_MARKER = /^\s*TYPO3SEARCH_(begin|end)\s*$/i;
// Same sections as the server-side BodyParser analyses
export function searchSections(root) {
    const doc = root.ownerDocument;
    const walker = doc.createTreeWalker(root, NodeFilter.SHOW_COMMENT);
    const sections = [];
    let depth = 0;
    let section = null;
    for (let node = walker.nextNode(); node; node = walker.nextNode()) {
        const type = SEARCH_MARKER.exec(node.data)?.[1]?.toLowerCase();
        if (type === "begin" && depth++ === 0) {
            section = doc.createRange();
            section.setStartAfter(node);
        }
        else if (type === "end" && depth > 0 && --depth === 0 && section) {
            section.setEndBefore(node);
            sections.push(section);
        }
    }
    return sections;
}
export function extractBody(doc) {
    const editables = doc.body.querySelectorAll("ve-editable-text, ve-editable-rich-text");
    const clone = doc.body.cloneNode(true);
    clone
        .querySelectorAll("ve-editable-text, ve-editable-rich-text")
        .forEach((copy, i) => {
        const editable = editables[i];
        const value = editable?.value;
        // Not upgraded yet: its light DOM still holds the server-rendered content
        if (value === undefined)
            return;
        if (editable?.localName === "ve-editable-text") {
            copy.replaceWith(doc.createTextNode(value));
            return;
        }
        const template = doc.createElement("template");
        template.innerHTML = value;
        copy.replaceWith(template.content);
    });
    clone
        .querySelectorAll(SKIPPED_ELEMENTS)
        .forEach((element) => element.remove());
    const sections = searchSections(clone);
    if (sections.length === 0)
        return clone.innerHTML;
    return sections
        .map((section) => {
        const wrapper = doc.createElement("div");
        wrapper.append(section.cloneContents());
        return wrapper.innerHTML.trim();
    })
        .join(" ");
}
