/**
 * The content comparison mode (see App\Support\ContentComparison): finds the elements showing a text saved in the admin
 * panel and marks them green when the text matches the original content, or red when it was edited.
 *
 * Texts are compared without whitespace, so line breaks, word-by-word animations and `<br>`s do not get in the way.
 * Navigation (menu, breadcrumbs, footer links) only shows interface texts, so it is skipped; a saved text that is also an
 * interface text (e.g. a page title equal to its menu item) is only looked for in headings and paragraphs.
 */
const normalize = (text) => (text ?? '').replace(/\s+/g, '');

const TEXT_BLOCKS = 'h1, h2, h3, h4, h5, h6, p';

const INLINE_TEXTS = `${TEXT_BLOCKS}, li, span, a, button, label, blockquote, figcaption, dt, dd, td, th`;

const SKIPPED_TAGS = new Set(['SCRIPT', 'STYLE', 'TEMPLATE', 'NOSCRIPT', 'SVG', 'svg', 'HEAD', 'TITLE']);

export default function compareContent(source) {
    const entries = new Map();

    JSON.parse(source.textContent).forEach(({ text, original, changed, interface: isInterfaceText }) => {
        const key = normalize(text);

        if (key.length < 2) {
            return;
        }

        const known = entries.get(key);

        // A text shown both as an edited and as an original value counts as edited.
        if (!known || (changed && !known.changed)) {
            entries.set(key, { changed, original, isInterfaceText });
        }
    });

    const elements = [...document.body.querySelectorAll('*')].filter(
        (element) => !SKIPPED_TAGS.has(element.tagName) && !element.closest('svg, nav, [data-compare-panel]'),
    );
    const marked = new Set();

    const mark = (element, { changed, original }) => {
        element.dataset.compare = changed ? 'changed' : 'same';
        element.title = changed ? `Было: ${original ?? '— (нового текста нет в исходниках)'}` : 'Совпадает с исходником';
        marked.add(element);
    };

    // The element showing exactly the text, the deepest one when a wrapper shows the same text.
    elements.forEach((element) => {
        const key = normalize(element.textContent);
        const entry = entries.get(key);

        if (entry?.isInterfaceText && !element.matches(TEXT_BLOCKS)) {
            return;
        }

        if (entry && ![...element.children].some((child) => normalize(child.textContent) === key)) {
            mark(element, entry);
            entry.found = true;
        }
    });

    // Long texts that are shown inside a bigger element (e.g. a figure and its caption in one line).
    entries.forEach((entry, key) => {
        if (entry.found || entry.isInterfaceText || key.length < 12) {
            return;
        }

        elements.forEach((element) => {
            // Only text elements: a layout block may hold one text split over its children, which is not the same place.
            if (!element.matches(INLINE_TEXTS) || !normalize(element.textContent).includes(key) ||[...element.children].some((child) => normalize(child.textContent).includes(key))) {
                return;
            }

            // An element showing an edited text next to an unchanged one (e.g. the two tones of a heading) counts as edited.
            if (!marked.has(element) || (entry.changed && element.dataset.compare !== 'changed')) {
                mark(element, entry);
            }
        });
    });

    ['same', 'changed'].forEach((status) => {
        const count = document.querySelectorAll(`[data-compare='${status}']`).length;
        const counter = document.querySelector(`[data-compare-count='${status}']`);

        if (counter) {
            counter.textContent = count;
        }
    });
}
