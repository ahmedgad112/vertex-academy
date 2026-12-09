import { router } from '@inertiajs/vue3';

/**
 * Site-wide motion:
 *  - scroll reveal: content inside <main> fades/slides in the first time it scrolls into view;
 *  - page transitions: <main> fades out on leave and in on arrival (no progress bar);
 *  - hover/touch prefetch: internal links load in the background so navigation feels instant.
 */

const REVEAL_TARGETS = [
    '.vx-card',
    '.display-title',
    '.eyebrow',
    '.body-copy',
    'h1',
    'h2',
    'h3',
    'section p',
    'section li',
    'section .vx-btn',
    'section img',
    'section video',
    'section figure',
    'section blockquote',
    '.grid > *',
    'section .rounded-2xl',
    'section .rounded-3xl',
    'table',
].join(',');

/** Text targets get the "rise and come into focus" variant. */
const TEXT_TARGETS = 'h1, h2, h3, p, li, .display-title, .eyebrow, .body-copy';

/** Elements that already run their own animation, or must never move (menus, dialogs). */
const REVEAL_SKIP = '[data-reveal-own], .vx-wipe, .vx-slide-in, .vx-blur-in, [role="menu"], [role="dialog"], dialog, .fixed, form, nav, aside, [data-no-reveal]';

/** Cards and grid items rise and grow into place. */
const CARD_TARGETS = '.vx-card, .grid > *, .rounded-2xl, .rounded-3xl, figure, blockquote, table';

const MAX_STAGGER_STEPS = 5;
const STAGGER_MS = 110;
const REVEAL_CLEANUP_MS = 1600;

const PREFETCH_HOVER_DELAY_MS = 65;
const PREFETCH_CACHE_FOR = '30s';
const NO_PREFETCH_PATH = /(logout|export|download|print|\.(pdf|csv|xlsx?|zip|png|jpe?g|webp|svg|mp4)$)/i;


/* ---------------------------------------------------------------- reveal */

let revealObserver = null;
const pendingReveal = new Set();

const revealNow = (element) => {
    pendingReveal.delete(element);
    revealObserver.unobserve(element);
    element.classList.add('is-revealed');
    window.setTimeout(() => {
        element.classList.remove('vx-reveal', ...REVEAL_VARIANTS, 'is-revealed');
        element.style.removeProperty('--vx-reveal-delay');
    }, REVEAL_CLEANUP_MS);
};

const REVEAL_VARIANTS = ['vx-reveal-text', 'vx-reveal-card', 'vx-reveal-start', 'vx-reveal-end', 'vx-reveal-plain'];

/** Two blocks side by side (text + photo) slide in from opposite sides. */
const isSideBySide = (element) => {
    const parent = element.parentElement;
    if (!parent || parent.children.length !== 2) {
        return false;
    }
    const style = window.getComputedStyle(parent);
    const columns = style.gridTemplateColumns?.split(' ').filter(Boolean).length ?? 0;

    return (style.display === 'grid' && columns === 2) || (style.display === 'flex' && style.flexDirection.startsWith('row') && parent.offsetWidth > 700);
};

const revealVariant = (element, step) => {
    if (element.matches('img, video')) {
        return 'vx-reveal-plain';
    }
    if (isSideBySide(element)) {
        return step % 2 === 0 ? 'vx-reveal-start' : 'vx-reveal-end';
    }
    if (element.matches(TEXT_TARGETS)) {
        return 'vx-reveal-text';
    }
    if (element.matches(CARD_TARGETS)) {
        return 'vx-reveal-card';
    }

    return 'vx-reveal-plain';
};

const scanForReveal = () => {
    document.querySelectorAll('main').forEach((main) => {
        const staggerByParent = new Map();

        main.querySelectorAll(REVEAL_TARGETS).forEach((element) => {
            if (element.hasAttribute('data-vx-reveal')) {
                return;
            }

            element.setAttribute('data-vx-reveal', '');

            // Parents animate their whole subtree, so nested targets stay put.
            if (element.closest(REVEAL_SKIP) || element.parentElement?.closest('[data-vx-reveal]')) {
                return;
            }

            const step = staggerByParent.get(element.parentElement) ?? 0;
            staggerByParent.set(element.parentElement, step + 1);

            element.style.setProperty('--vx-reveal-delay', `${Math.min(step, MAX_STAGGER_STEPS) * STAGGER_MS}ms`);
            element.classList.add('vx-reveal', revealVariant(element, step));
            pendingReveal.add(element);
            revealObserver.observe(element);
        });
    });
};

let scanQueued = false;
const queueScan = () => {
    if (scanQueued) {
        return;
    }
    scanQueued = true;
    window.requestAnimationFrame(() => {
        scanQueued = false;
        scanForReveal();
    });
};

const startReveal = () => {
    revealObserver = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    revealNow(entry.target);
                }
            });
        },
        { threshold: 0.15, rootMargin: '0px 0px -12% 0px' },
    );

    new MutationObserver(queueScan).observe(document.body, { childList: true, subtree: true });

    // Jumping past content (anchors, fast flicks) never makes it "intersect": reveal anything already above the fold.
    let catchUpQueued = false;
    window.addEventListener(
        'scroll',
        () => {
            if (catchUpQueued || !pendingReveal.size) {
                return;
            }
            catchUpQueued = true;
            window.requestAnimationFrame(() => {
                catchUpQueued = false;
                pendingReveal.forEach((element) => {
                    if (!element.isConnected) {
                        pendingReveal.delete(element);
                    } else if (element.getBoundingClientRect().bottom < 0) {
                        revealNow(element);
                    }
                });
            });
        },
        { passive: true },
    );
    queueScan();
};

/* ------------------------------------------------------- page transitions */

let lastPage = { component: null, path: null };

const animateMains = (className) => {
    document.querySelectorAll('main').forEach((main) => {
        main.classList.remove('vx-page-enter', 'vx-page-leave');
        if (className) {
            void main.offsetWidth;
            main.classList.add(className);
        }
    });
};

const startPageTransitions = () => {
    router.on('start', (event) => {
        const visit = event.detail.visit;
        if (visit.prefetch || visit.preserveState === true || visit.only?.length) {
            return;
        }

        // Inertia resets scroll with scrollTo(); skip the CSS smooth scroll so the new page appears at the top at once.
        document.documentElement.style.scrollBehavior = 'auto';

        if (visit.method === 'get') {
            animateMains('vx-page-leave');
        }
    });

    router.on('navigate', (event) => {
        const page = event.detail.page;
        const path = new URL(page.url, window.location.origin).pathname;
        const changed = page.component !== lastPage.component || path !== lastPage.path;
        lastPage = { component: page.component, path };

        window.requestAnimationFrame(() => {
            animateMains(changed ? 'vx-page-enter' : null);
            window.requestAnimationFrame(() => document.documentElement.style.removeProperty('scroll-behavior'));
        });
    });

    router.on('finish', () => {
        document.querySelectorAll('main.vx-page-leave').forEach((main) => main.classList.remove('vx-page-leave'));
    });
};

/* ---------------------------------------------------------------- prefetch */

const prefetchableUrl = (anchor) => {
    if (!anchor || anchor.target === '_blank' || anchor.hasAttribute('download') || anchor.hasAttribute('data-no-prefetch')) {
        return null;
    }

    const url = new URL(anchor.href, window.location.href);
    if (url.origin !== window.location.origin || NO_PREFETCH_PATH.test(url.pathname)) {
        return null;
    }
    if (url.pathname === window.location.pathname && url.search === window.location.search) {
        return null;
    }

    return url.pathname + url.search;
};

const prefetch = (anchor) => {
    const url = prefetchableUrl(anchor);
    if (url) {
        router.prefetch(url, { method: 'get' }, { cacheFor: PREFETCH_CACHE_FOR });
    }
};

const startPrefetch = () => {
    let hoverTimer = null;

    document.addEventListener('mouseover', (event) => {
        const anchor = event.target.closest?.('a[href]');
        window.clearTimeout(hoverTimer);
        if (anchor) {
            hoverTimer = window.setTimeout(() => prefetch(anchor), PREFETCH_HOVER_DELAY_MS);
        }
    });

    document.addEventListener('touchstart', (event) => prefetch(event.target.closest?.('a[href]')), { passive: true });

    // Saving anything may change what other pages show: drop the prefetched copies.
    router.on('start', (event) => {
        if (event.detail.visit.method !== 'get') {
            router.flushAll();
        }
    });
};

export function installMotion() {
    startPageTransitions();
    startPrefetch();

    // Reduced-motion users still get the reveal, as a plain fade (see app.css).
    if ('IntersectionObserver' in window) {
        startReveal();
    }
}
