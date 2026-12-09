/**
 * v-reveal: adds `is-visible` to the element the first time it scrolls into view,
 * which plays the .vx-wipe / .vx-slide-in / .vx-blur-in transitions inside it.
 */
export const vReveal = {
    mounted(element) {
        element.setAttribute('data-reveal-own', '');

        if (typeof IntersectionObserver === 'undefined') {
            element.classList.add('is-visible');
            return;
        }

        const observer = new IntersectionObserver(
            (entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        element.classList.add('is-visible');
                        observer.disconnect();
                    }
                });
            },
            { threshold: 0.2 },
        );

        observer.observe(element);
        element._vxRevealObserver = observer;
    },
    unmounted(element) {
        element._vxRevealObserver?.disconnect();
    },
};
