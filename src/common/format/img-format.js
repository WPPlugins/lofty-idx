// Listing photos come back from the API as full-size originals
// (.../original_<name>.jpeg). The image CDN serves a resized rendition when the
// file name is prefixed with w<width>_ (.../w800_original_<name>.jpeg).
//
// Keep in sync with LoftyIDXHouseHelper::resizeImage() / imageSrcset() in PHP:
// the cards are rendered by Twig first and then re-rendered by Vue, so both
// sides must produce the same URLs or the browser downloads each photo twice.

const RESIZABLE_HOST = /\/(cdn|image|img)\.(chime\.me|lofty\.com)\//;
const NOT_RESIZABLE_EXT = /\.(gif|svg)$/;
const SIZE_PREFIX = /^(?:w|h)\d+_/;

// Listing cards (grid / slider / gallery / search results).
export const CARD_IMG_WIDTH = 800;
export const CARD_IMG_WIDTHS = [400, 800, 1200, 1600];
// Do not use sizes="auto" here. Measured on the search page in Chrome: with `auto`
// every card photo was requested twice (the 1200 rendition as well as the 400 one);
// with explicit lengths each photo is requested once, and Twig and Vue pick the same.
export const CARD_IMG_SIZES = '(max-width: 600px) 100vw, 400px';
// Featured-listing layouts (grid / slider / gallery) render larger cards.
export const FEATURE_IMG_SIZES = '(max-width: 600px) 100vw, 50vw';
// Small fixed-size thumbnails (map marker popup, note popup).
export const THUMB_IMG_WIDTH = 400;

function canResize(src) {
  return typeof src === 'string'
    && src !== ''
    && src.indexOf('/doc/fs/') === -1
    && !NOT_RESIZABLE_EXT.test(src)
    && RESIZABLE_HOST.test(src);
}

// Returns the URL of the rendition `width` px wide, or `src` unchanged when the
// image is not hosted on the resizing CDN (e.g. a photo served by the MLS).
export function resizeImg(src, width = CARD_IMG_WIDTH) {
  if (!canResize(src)) {
    return src;
  }
  const parts = src.split('/');
  const name = parts[parts.length - 1].replace(SIZE_PREFIX, '');
  parts[parts.length - 1] = `w${width}_${name}`;
  return parts.join('/');
}

// In templates keep the attribute order: loading, :sizes, :srcset, :src.
// Vue sets attributes one by one in template order and the browser reacts to each:
// src before srcset downloads the fallback first, and srcset before sizes picks a
// rendition for the default 100vw. Either way the photo is fetched twice.
//
// Returns a srcset string, or undefined (so Vue drops the attribute) when the
// image cannot be resized.
export function imgSrcset(src, widths = CARD_IMG_WIDTHS) {
  if (!canResize(src)) {
    return undefined;
  }
  return widths.map((w) => `${resizeImg(src, w)} ${w}w`).join(', ');
}
