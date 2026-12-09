import { usePage } from '@inertiajs/vue3';

/**
 * Photos of the public pages. The server shares every slot already resolved
 * (admin upload, or the stock default in public/images/site) as `sitePhotos`.
 * Slots are listed in app/Support/SitePhotos.php.
 */
const page = usePage();

const TRACK_SLOTS = 6;

/**
 * URL of one photo slot, e.g. photo('faq_banner').
 */
export const photo = (slot) => page.props?.sitePhotos?.[slot] ?? '';

/**
 * Photo of the n-th discipline track card (matches the "home.hero.disciplines" list order).
 */
export const trackPhoto = (index) => photo(`track_${(index % TRACK_SLOTS) + 1}`);

/**
 * Fallback photo for the n-th card in a list that has no uploaded image.
 */
export const fallbackPhoto = (index) => trackPhoto(index);
