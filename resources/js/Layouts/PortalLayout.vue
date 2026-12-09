<script setup>
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import ImpersonationBanner from '@/Components/ImpersonationBanner.vue';
import ProfileReminderBanner from '@/Components/ProfileReminderBanner.vue';
import SidebarAccountPanel from '@/Components/SidebarAccountPanel.vue';
import { useLang } from '@/Composables/useLang';
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';

const props = defineProps({
    portal: {
        type: String,
        required: true,
    },
    title: {
        type: String,
        required: true,
    },
    links: {
        type: Array,
        default: () => [],
    },
});

const page = usePage();
const { t, direction } = useLang();
const mobileOpen = ref(false);
const menuFilter = ref('');
const navElement = ref(null);

/** Only long menus (the admin portal) get the quick filter box. */
const showMenuFilter = computed(() => props.links.length > 8);

const closeOnEscape = (event) => {
    if (event.key === 'Escape') {
        mobileOpen.value = false;
    }
};

/** Keeps the current page's link visible when the menu is longer than the screen. */
const revealActiveLink = () => {
    nextTick(() => {
        navElement.value?.querySelector('[aria-current="page"]')?.scrollIntoView({ block: 'nearest' });
    });
};

let stopNavigateListener = null;

onMounted(() => {
    window.addEventListener('keydown', closeOnEscape);
    stopNavigateListener = router.on('navigate', () => {
        mobileOpen.value = false;
        menuFilter.value = '';
    });
    revealActiveLink();
});

onBeforeUnmount(() => {
    window.removeEventListener('keydown', closeOnEscape);
    stopNavigateListener?.();
    document.documentElement.classList.remove('overflow-hidden');
});

watch(mobileOpen, (open) => {
    document.documentElement.classList.toggle('overflow-hidden', open);

    if (open) {
        revealActiveLink();
    }
});

const chipClass = computed(() =>
    props.portal === 'admin' ? 'bg-vx-accent/15 text-vx-accent' : 'bg-vx-accent/10 text-vx-accent',
);

const isActive = (match) => {
    if (Array.isArray(match)) {
        return match.some((pattern) => route().current(pattern));
    }

    return route().current(match);
};

/** Outline icons drawn on a 24px grid with a 1.6 stroke, one distinct shape per menu entry. */
const sidebarIconPaths = {
    overview: 'M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z',
    courses: 'M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25',
    library: 'M2.25 12.75V12A2.25 2.25 0 0 1 4.5 9.75h15A2.25 2.25 0 0 1 21.75 12v.75m-8.69-6.44-2.12-2.12a1.5 1.5 0 0 0-1.061-.44H4.5A2.25 2.25 0 0 0 2.25 6v12a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9a2.25 2.25 0 0 0-2.25-2.25h-5.379a1.5 1.5 0 0 1-1.06-.44Z',
    batches: 'M6 6.878V6a2.25 2.25 0 0 1 2.25-2.25h7.5A2.25 2.25 0 0 1 18 6v.878m-12 0c.235-.083.487-.128.75-.128h10.5c.263 0 .515.045.75.128m-12 0A2.25 2.25 0 0 0 4.5 9v.878m13.5-3A2.25 2.25 0 0 1 19.5 9v.878m0 0a2.246 2.246 0 0 0-.75-.128H5.25c-.263 0-.515.045-.75.128m15 0A2.25 2.25 0 0 1 21 12v6a2.25 2.25 0 0 1-2.25 2.25H5.25A2.25 2.25 0 0 1 3 18v-6c0-.98.626-1.813 1.5-2.122',
    finances: 'M2.25 18.75a60.07 60.07 0 0 1 15.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 0 1 3 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 0 0-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 0 1-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 0 0 3 15h-.75M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm3 0h.008v.008H18V10.5Zm-12 0h.008v.008H6V10.5Z',
    reports: 'M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z',
    certificates: 'M12 3a5.25 5.25 0 1 0 0 10.5A5.25 5.25 0 0 0 12 3Zm0 3.25.88 1.78 1.97.29-1.43 1.39.34 1.96L12 10.75l-1.76.92.34-1.96-1.43-1.39 1.97-.29L12 6.25ZM8.6 12.4 7.5 21l4.5-2.25L16.5 21l-1.1-8.6',
    site: 'M9 17.25v1.007a3 3 0 0 1-.879 2.122L7.5 21h9l-.621-.621A3 3 0 0 1 15 18.257V17.25m6-12V15a2.25 2.25 0 0 1-2.25 2.25H5.25A2.25 2.25 0 0 1 3 15V5.25m18 0A2.25 2.25 0 0 0 18.75 3H5.25A2.25 2.25 0 0 0 3 5.25m18 0V12a2.25 2.25 0 0 1-2.25 2.25H5.25A2.25 2.25 0 0 1 3 12V5.25',
    schools: 'M4.26 10.147a60.438 60.438 0 0 0-.491 6.347A48.62 48.62 0 0 1 12 20.904a48.62 48.62 0 0 1 8.232-4.41 60.46 60.46 0 0 0-.491-6.347m-15.482 0a50.636 50.636 0 0 0-2.658-.813A59.906 59.906 0 0 1 12 3.493a59.903 59.903 0 0 1 10.399 5.84c-.896.248-1.783.52-2.658.814m-15.482 0A50.717 50.717 0 0 1 12 13.489a50.702 50.702 0 0 1 7.74-3.342M6.75 15a.75.75 0 1 0 0-1.5.75.75 0 0 0 0 1.5Zm0 0v-3.675A55.378 55.378 0 0 1 12 8.443m-7.007 11.55A5.981 5.981 0 0 0 6.75 15.75v-1.5',
    activity: 'M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z',
    users: 'M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z',
    learners: 'M15 9h3.75M15 12h3.75M15 15h3.75M4.5 19.5h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Zm6-10.125a1.875 1.875 0 1 1-3.75 0 1.875 1.875 0 0 1 3.75 0Zm1.294 6.336a6.721 6.721 0 0 1-3.17.789 6.721 6.721 0 0 1-3.168-.789 3.376 3.376 0 0 1 6.338 0Z',
    requests: 'M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-.1-.664m-5.8 0A2.251 2.251 0 0 1 13.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25ZM6.75 12h.008v.008H6.75V12Zm0 3h.008v.008H6.75V15Zm0 3h.008v.008H6.75V18Z',
    instructor: 'M18 7.5v3m0 0v3m0-3h3m-3 0h-3m-2.25-4.125a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0ZM3 19.235v-.11a6.375 6.375 0 0 1 12.75 0v.109A12.318 12.318 0 0 1 9.374 21c-2.331 0-4.512-.645-6.374-1.766Z',
    roles: 'M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z',
    inbox: 'M2.25 13.5h3.86a2.25 2.25 0 0 1 2.01 1.24l.27.53a2.25 2.25 0 0 0 2.01 1.23h3.2a2.25 2.25 0 0 0 2.01-1.23l.27-.53a2.25 2.25 0 0 1 2.01-1.24h3.86M2.25 13.5V18a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18v-4.5M2.25 13.5 4.67 5.3A2.25 2.25 0 0 1 6.83 3.75h10.34a2.25 2.25 0 0 1 2.16 1.55l2.42 8.2',
    mail: 'M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75',
    jobs: 'M20.25 14.15v4.25c0 1.094-.787 2.036-1.872 2.18-2.087.277-4.216.42-6.378.42s-4.291-.143-6.378-.42c-1.085-.144-1.872-1.086-1.872-2.18v-4.25m16.5 0a2.18 2.18 0 0 0 .75-1.661V8.706c0-1.081-.768-2.015-1.837-2.175a48.114 48.114 0 0 0-3.413-.387m4.5 8.006c-.194.165-.42.295-.673.38A23.978 23.978 0 0 1 12 15.75c-2.648 0-5.195-.429-7.577-1.22a2.016 2.016 0 0 1-.673-.38m0 0A2.18 2.18 0 0 1 3 12.489V8.706c0-1.081.768-2.015 1.837-2.175a48.111 48.111 0 0 1 3.413-.387m7.5 0V5.25A2.25 2.25 0 0 0 13.5 3h-3a2.25 2.25 0 0 0-2.25 2.25v.894m7.5 0a48.667 48.667 0 0 0-7.5 0',
    attendance: 'M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5m-11.25-3 1.5 1.5 3-3',
    profile: 'M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z',
};

const groupedLinks = computed(() => {
    const byGroup = new Map();

    props.links.forEach((link) => {
        const key = link.group ?? 'main';

        if (!byGroup.has(key)) {
            byGroup.set(key, []);
        }

        byGroup.get(key).push(link);
    });

    const headingKeys = {
        overview: 'portal.section.overview',
        courses: 'portal.section.courses',
        communication: 'portal.section.communication',
        finances: 'portal.section.finances',
        reports: 'portal.section.reports',
        users: 'portal.section.people',
        administration: 'portal.section.administration',
        content: 'portal.section.content',
        activity: 'portal.section.activity',
        settings: 'portal.section.settings',
        academy: 'portal.section.academy',
        learning: 'portal.section.learning',
        management: 'portal.section.management',
        account: 'portal.section.account',
    };

    const preferredOrder = [
        'overview',
        'courses',
        'users',
        'communication',
        'finances',
        'reports',
        'content',
        'administration',
        'activity',
        'settings',
        'academy',
        'learning',
        'management',
        'account',
    ];

    const orderedKeys = [
        ...preferredOrder.filter((key) => byGroup.has(key)),
        ...[...byGroup.keys()].filter((key) => !preferredOrder.includes(key)),
    ];

    return orderedKeys.map((key) => ({
        key,
        heading: headingKeys[key] ? t(headingKeys[key]) : '',
        items: byGroup.get(key),
    }));
});

const profileHref = computed(() =>
    ['student', 'instructor'].includes(props.portal) ? route(`${props.portal}.profile.edit`) : route('profile.edit'),
);

const profileMatch = computed(() => (props.portal === 'admin' ? 'profile.*' : `${props.portal}.profile.*`));

const visibleGroups = computed(() => {
    const term = menuFilter.value.trim().toLowerCase();

    if (!term) {
        return groupedLinks.value;
    }

    return groupedLinks.value
        .map((group) => ({
            ...group,
            items: group.items.filter(
                (link) => link.label.toLowerCase().includes(term) || group.heading.toLowerCase().includes(term),
            ),
        }))
        .filter((group) => group.items.length > 0);
});
</script>

<template>
    <div class="min-h-screen overflow-x-hidden bg-vx-bg text-vx-ink" :dir="direction">
        <!-- Phone backdrop -->
        <Transition
            enter-active-class="transition-opacity duration-200"
            enter-from-class="opacity-0"
            leave-active-class="transition-opacity duration-200"
            leave-to-class="opacity-0"
        >
            <div
                v-if="mobileOpen"
                class="fixed inset-0 z-40 bg-black/55 backdrop-blur-[2px] lg:hidden"
                aria-hidden="true"
                @click="mobileOpen = false"
            />
        </Transition>

        <!-- One sidebar: fixed on desktop, slide-in drawer on phones -->
        <aside
            id="portal-sidebar"
            class="vx-on-dark fixed inset-y-0 z-50 flex w-72 max-w-[85vw] flex-col bg-vx-band text-vx-ink shadow-2xl transition-transform duration-300 ease-out ltr:left-0 ltr:border-e rtl:right-0 rtl:border-s border-vx-line/20 lg:max-w-none lg:shadow-none"
            :class="mobileOpen ? 'translate-x-0' : 'max-lg:ltr:-translate-x-full max-lg:rtl:translate-x-full'"
            :aria-label="t('nav.menu')"
        >
            <div class="shrink-0 border-b border-vx-line/20 px-6 pb-5 pt-6">
                <div class="flex items-center gap-3">
                    <span class="h-11 w-11 shrink-0 overflow-hidden rounded-full ring-1 ring-vx-accent/50">
                        <ApplicationLogo />
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="font-display text-xl font-medium uppercase leading-none tracking-[0.25em] rtl:tracking-normal">Vertex</p>
                        <p class="mt-1.5 truncate font-mono text-[0.62rem] uppercase tracking-[0.18em] text-vx-accent rtl:tracking-normal">
                            {{ title }}
                        </p>
                    </div>
                    <button
                        type="button"
                        class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-vx-line/30 text-vx-muted transition hover:text-vx-ink lg:hidden"
                        @click="mobileOpen = false"
                    >
                        <span class="sr-only">{{ t('common.close') }}</span>
                        <svg viewBox="0 0 20 20" fill="currentColor" class="h-4 w-4" aria-hidden="true">
                            <path d="M5.28 4.22a.75.75 0 00-1.06 1.06L8.94 10l-4.72 4.72a.75.75 0 101.06 1.06L10 11.06l4.72 4.72a.75.75 0 101.06-1.06L11.06 10l4.72-4.72a.75.75 0 00-1.06-1.06L10 8.94 5.28 4.22z" />
                        </svg>
                    </button>
                </div>

                <Link
                    :href="profileHref"
                    class="mt-4 flex items-center gap-3 rounded-2xl bg-vx-elevated/55 px-2.5 py-2 transition hover:bg-vx-elevated/75"
                    :class="isActive(profileMatch) ? 'ring-1 ring-vx-accent/40' : ''"
                    :aria-label="t('nav.profile')"
                >
                    <span class="relative h-11 w-11 shrink-0 overflow-hidden rounded-xl bg-vx-band ring-1 ring-vx-line/25">
                        <img
                            v-if="page.props.auth.user.photo_url"
                            :src="page.props.auth.user.photo_url"
                            :alt="page.props.auth.user.name"
                            class="h-full w-full object-cover"
                        />
                        <span v-else class="inline-flex h-full w-full items-center justify-center text-vx-muted" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5">
                                <path :d="sidebarIconPaths.profile" />
                            </svg>
                        </span>
                    </span>
                    <span class="min-w-0 flex-1 text-start">
                        <span class="block truncate text-sm font-semibold text-vx-ink">{{ page.props.auth.user.name }}</span>
                        <span class="mt-0.5 block truncate text-xs text-vx-muted">{{ page.props.auth.user.email }}</span>
                    </span>
                    <span class="shrink-0 rounded-sm px-1.5 py-0.5 text-[0.58rem] font-semibold uppercase tracking-[0.12em] rtl:tracking-normal" :class="chipClass">
                        {{ page.props.auth.user.role_label }}
                    </span>
                </Link>

                <label v-if="showMenuFilter" class="relative mt-4 block">
                    <span class="sr-only">{{ t('nav.menu_search') }}</span>
                    <svg viewBox="0 0 20 20" fill="currentColor" class="pointer-events-none absolute top-1/2 h-4 w-4 -translate-y-1/2 text-vx-muted ltr:left-3 rtl:right-3" aria-hidden="true">
                        <path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 100 11 5.5 5.5 0 000-11zM2 9a7 7 0 1112.45 4.39l3.08 3.08a.75.75 0 11-1.06 1.06l-3.08-3.08A7 7 0 012 9z" clip-rule="evenodd" />
                    </svg>
                    <input
                        v-model="menuFilter"
                        type="search"
                        :placeholder="t('nav.menu_search')"
                        class="w-full rounded-xl border border-vx-line/25 bg-vx-elevated/40 py-2 text-sm text-vx-ink placeholder:text-vx-muted/80 focus:border-vx-accent/60 focus:ring-0 ltr:pl-9 ltr:pr-3 rtl:pl-3 rtl:pr-9"
                    />
                </label>
            </div>

            <nav ref="navElement" class="vx-sidebar-scroll min-h-0 flex-1 overflow-y-auto overscroll-contain px-4 py-3">
                <section
                    v-for="(group, index) in visibleGroups"
                    :key="group.key"
                    class="py-3"
                    :class="index < visibleGroups.length - 1 ? 'border-b border-vx-line/15' : ''"
                >
                    <p
                        v-if="group.heading"
                        class="flex items-center gap-2 px-2 pb-2 text-[0.62rem] font-semibold uppercase tracking-[0.2em] text-vx-accent/85 rtl:tracking-normal"
                    >
                        <span class="truncate">{{ group.heading }}</span>
                        <span class="h-px flex-1 bg-gradient-to-r from-vx-accent/25 to-transparent rtl:bg-gradient-to-l" aria-hidden="true" />
                    </p>
                    <div class="space-y-1">
                        <Link
                            v-for="link in group.items"
                            :key="link.href"
                            :href="link.href"
                            :aria-current="isActive(link.match) ? 'page' : undefined"
                            class="group relative flex items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium transition-all duration-200"
                            :class="
                                isActive(link.match)
                                    ? 'bg-vx-accent/12 text-vx-accent shadow-[0_0_0_1px_rgb(var(--vx-accent)/0.15)]'
                                    : 'text-vx-muted hover:bg-vx-elevated/55 hover:text-vx-ink'
                            "
                        >
                            <span
                                v-if="isActive(link.match)"
                                class="absolute inset-y-2 w-[3px] rounded-full bg-vx-accent ltr:-left-4 rtl:-right-4"
                                aria-hidden="true"
                            />
                            <span
                                class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border transition-all duration-200"
                                :class="
                                    isActive(link.match)
                                        ? 'border-vx-accent/50 bg-gradient-to-br from-vx-accent/25 to-vx-accent/5 text-vx-accent shadow-[0_4px_14px_-6px_rgb(var(--vx-accent)/0.6)]'
                                        : 'border-vx-line/30 bg-vx-elevated/20 text-vx-muted/95 group-hover:border-vx-accent/35 group-hover:bg-vx-elevated/50 group-hover:text-vx-ink'
                                "
                            >
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" class="h-[1.15rem] w-[1.15rem]" aria-hidden="true">
                                    <path :d="sidebarIconPaths[link.icon] || sidebarIconPaths.overview" />
                                </svg>
                            </span>
                            <span class="min-w-0 flex-1 truncate">{{ link.label }}</span>
                            <span
                                v-if="link.badge"
                                class="flex h-5 min-w-5 shrink-0 items-center justify-center rounded-full bg-rose-500 px-1.5 text-[0.65rem] font-bold text-white"
                            >
                                {{ link.badge }}
                            </span>
                        </Link>
                    </div>
                </section>

                <p v-if="visibleGroups.length === 0" class="px-2 py-6 text-center text-sm text-vx-muted">
                    {{ t('nav.menu_search_empty') }}
                </p>
            </nav>

            <div class="shrink-0 border-t border-vx-line/20 px-4 py-3">
                <SidebarAccountPanel />
            </div>
        </aside>

        <div class="min-w-0 ltr:lg:ml-72 rtl:lg:mr-72">
            <ImpersonationBanner />
            <ProfileReminderBanner v-if="portal === 'student'" />

            <nav class="sticky top-0 z-30 border-b border-vx-line/20 bg-vx-surface/95 backdrop-blur">
                <div class="flex min-h-14 items-center justify-between gap-3 px-4 py-2 sm:min-h-16 sm:px-6 lg:px-8">
                    <div class="flex min-w-0 flex-1 items-center gap-3 lg:hidden">
                        <button
                            type="button"
                            class="relative inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-vx-line/30 text-vx-ink"
                            aria-controls="portal-sidebar"
                            :aria-expanded="mobileOpen"
                            @click="mobileOpen = true"
                        >
                            <span class="sr-only">{{ t('nav.menu') }}</span>
                            <svg viewBox="0 0 20 20" fill="currentColor" class="h-5 w-5" aria-hidden="true">
                                <path fill-rule="evenodd" d="M2.75 5.5a.75.75 0 01.75-.75h13a.75.75 0 010 1.5h-13a.75.75 0 01-.75-.75zm0 4.5a.75.75 0 01.75-.75h13a.75.75 0 010 1.5h-13A.75.75 0 012.75 10zm0 4.5a.75.75 0 01.75-.75h8a.75.75 0 010 1.5h-8a.75.75 0 01-.75-.75z" clip-rule="evenodd" />
                            </svg>
                            <span
                                v-if="page.props.pendingInstructorRequests"
                                class="absolute -top-1 h-2.5 w-2.5 rounded-full bg-rose-500 ring-2 ring-vx-surface ltr:-right-1 rtl:-left-1"
                                aria-hidden="true"
                            />
                        </button>
                        <span class="h-9 w-9 shrink-0 overflow-hidden rounded-full">
                            <ApplicationLogo />
                        </span>
                        <p class="truncate font-display text-base font-medium text-vx-ink sm:text-lg">{{ title }}</p>
                    </div>

                    <div class="hidden min-w-0 lg:flex lg:items-center lg:gap-3">
                        <span class="shrink-0 rounded-sm px-2.5 py-1 text-[0.65rem] font-semibold uppercase tracking-[0.16em] rtl:tracking-normal" :class="chipClass">
                            {{ page.props.auth.user.role_label }}
                        </span>
                        <p class="truncate text-sm text-vx-muted">{{ page.props.auth.user.name }}</p>
                    </div>
                </div>
            </nav>

            <header v-if="$slots.header" class="border-b border-vx-line/20 bg-vx-surface/60">
                <div class="px-4 py-5 sm:px-6 sm:py-6 lg:px-8">
                    <slot name="header" />
                </div>
            </header>

            <main class="min-w-0">
                <slot />
            </main>
        </div>
        <ConfirmDialog />
    </div>
</template>
