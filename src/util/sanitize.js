import DOMPurify from 'dompurify';

// http(s), mailto, tel and relative urls. Everything else with a scheme (javascript:, data:,
// vbscript: ...) is refused. Same shape as DOMPurify's default, with a shorter scheme list.
const SAFE_URI = /^(?:(?:https?|mailto|tel):|[^a-z]|[a-z+.\-]+(?:[^a-z+.\-:]|$))/i;

/**
 * Whether a url may be used as a link target. Control characters and whitespace are dropped
 * first, the way browsers do, so "java\tscript:" is seen as javascript:.
 */
export function isSafeUrl(url) {
    if (typeof url !== 'string') {
        return false;
    }
    // eslint-disable-next-line no-control-regex
    const cleaned = url.replace(/[\u0000- \u007f-\u009f]/g, '');
    return cleaned === '' || SAFE_URI.test(cleaned);
}

/** The url when it is safe to link to, otherwise the fallback. */
export function safeUrl(url, fallback = '') {
    return isSafeUrl(url) ? url : fallback;
}

/**
 * Disclaimer shown to visitors (register popup, home valuation): text with links only.
 * The value is written by a site administrator; see VRP-1750.
 */
export function sanitizeDisclaimer(html) {
    return DOMPurify.sanitize(String(html ?? ''), {
        ALLOWED_TAGS: ['a'],
        ALLOWED_ATTR: ['href', 'target', 'rel', 'class'],
        ALLOWED_URI_REGEXP: SAFE_URI,
    });
}

/**
 * Markup the disclaimer editor loads back into its contenteditable: the links it inserted
 * (contenteditable="false" keeps the caret out of them) and the line breaks the browser adds.
 */
export function sanitizeDisclaimerEditor(html) {
    return DOMPurify.sanitize(String(html ?? ''), {
        ALLOWED_TAGS: ['a', 'br', 'div', 'p'],
        ALLOWED_ATTR: ['href', 'target', 'rel', 'class', 'contenteditable'],
        ALLOWED_URI_REGEXP: SAFE_URI,
    });
}

/**
 * Markup the meta tag editor loads back into its contenteditable: variable chips
 * (<span class="lofty-variable-tag">) and line breaks. The meta tags themselves are stored as
 * escaped text, so they are not affected.
 */
export function sanitizeMetaTagEditor(html) {
    return DOMPurify.sanitize(String(html ?? ''), {
        ALLOWED_TAGS: ['span', 'br', 'div', 'p'],
        ALLOWED_ATTR: ['class', 'contenteditable'],
    });
}
