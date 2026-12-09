<script setup>
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import ImpersonationBanner from '@/Components/ImpersonationBanner.vue';
import ProfileReminderBanner from '@/Components/ProfileReminderBanner.vue';
import SidebarAccountPanel from '@/Components/SidebarAccountPanel.vue';
import { useLang } from '@/Composables/useLang';
import { useTheme } from '@/Composables/useTheme';
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';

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
const { t, direction, locale, setLocale } = useLang();
const { theme, setPreference } = useTheme();
const mobileOpen = ref(false);

/** Desktop sidebar can shrink to an icon rail; the choice is remembered per browser. */
const COLLAPSE_KEY = 'vertex-sidebar-collapsed';
const collapsed = ref(false);

const toggleCollapsed = () => {
    collapsed.value = !collapsed.value;
    try {
        localStorage.setItem(COLLAPSE_KEY, collapsed.value ? '1' : '0');
    } catch (error) {
        // Storage can be unavailable (private mode).
    }
};

const closeOnEscape = (event) => {
    if (event.key === 'Escape') {
        mobileOpen.value = false;
    }
};

let stopNavigateListener = null;

onMounted(() => {
    try {
        collapsed.value = localStorage.getItem(COLLAPSE_KEY) === '1';
    } catch (error) {
        // ignore
    }
    window.addEventListener('keydown', closeOnEscape);
    stopNavigateListener = router.on('navigate', () => (mobileOpen.value = false));
});

onBeforeUnmount(() => {
    window.removeEventListener('keydown', closeOnEscape);
    stopNavigateListener?.();
    document.documentElement.classList.remove('overflow-hidden');
});

// Stop the page behind the drawer from scrolling.
watch(mobileOpen, (open) => document.documentElement.classList.toggle('overflow-hidden', open));

const initials = computed(() =>
    (page.props.auth.user.name || '?')
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2)
        .map((part) => part[0])
        .join('')
        .toUpperCase(),
);

const accent = computed(() => {
    if (props.portal === 'admin') {
        return {
            sidebar: 'vx-on-dark bg-vx-band',
            chip: 'bg-vx-accent/15 text-vx-accent',
        };
    }

    if (props.portal === 'instructor') {
        return {
            sidebar: 'vx-on-dark bg-vx-band',
            chip: 'bg-vx-accent/10 text-vx-accent',
        };
    }

    return {
        sidebar: 'vx-on-dark bg-vx-band',
        chip: 'bg-vx-accent/10 text-vx-accent',
    };
});

const isActive = (match) => {
    if (Array.isArray(match)) {
        return match.some((pattern) => route().current(pattern));
    }

    return route().current(match);
};

const sidebarIconPaths = {
    overview: 'M3.75 4.5h5.5v5.5h-5.5V4.5zm7 0h5.5v5.5h-5.5V4.5zm-7 7h5.5v5.5h-5.5v-5.5zm7 0h5.5v5.5h-5.5v-5.5z',
    courses: 'M4 5.5A1.5 1.5 0 015.5 4h9A1.5 1.5 0 0116 5.5v9a1.5 1.5 0 01-1.5 1.5h-9A1.5 1.5 0 014 14.5v-9zM7 7.25h6v1.5H7v-1.5zm0 3h6v1.5H7v-1.5zm0 3h4v1.5H7v-1.5z',
    library:
        'M5 3.75A.75.75 0 015.75 3h2.5a.75.75 0 01.75.75V16.5a.75.75 0 01-1.2.6L6.5 15.35l-1.3 1.75a.75.75 0 01-1.2-.6V3.75zM11 3.75A.75.75 0 0111.75 3h2.5a.75.75 0 01.75.75V16.5a.75.75 0 01-1.2.6l-1.3-1.75-1.3 1.75a.75.75 0 01-1.2-.6V3.75z',
    batches: 'M3.5 5.75A.75.75 0 014.25 5h11.5a.75.75 0 010 1.5H4.25a.75.75 0 01-.75-.75zm0 4A.75.75 0 014.25 9h11.5a.75.75 0 010 1.5H4.25a.75.75 0 01-.75-.75zm0 4a.75.75 0 01.75-.75h7.5a.75.75 0 010 1.5h-7.5a.75.75 0 01-.75-.75z',
    finances:
        'M10 2.5a7.5 7.5 0 100 15 7.5 7.5 0 000-15zM9.25 6.5a.75.75 0 011.5 0v.35c.52.08.98.3 1.34.62a.75.75 0 11-.92 1.18c-.22-.17-.5-.27-.92-.27-.58 0-.95.3-.95.7 0 .36.2.55.84.74l.5.15c1.1.33 1.78.9 1.78 1.86 0 .95-.7 1.62-1.67 1.8v.37a.75.75 0 01-1.5 0v-.38c-.6-.1-1.12-.36-1.5-.74a.75.75 0 111.1-1.02c.2.22.5.36.9.36.55 0 .93-.28.93-.7 0-.35-.2-.56-.86-.76l-.48-.15c-1.08-.33-1.78-.9-1.78-1.9 0-.95.7-1.6 1.69-1.78V6.5z',
    reports:
        'M4.5 3.75A.75.75 0 015.25 3h9.5a.75.75 0 01.75.75v12.5a.75.75 0 01-.75.75h-9.5a.75.75 0 01-.75-.75V3.75zM7 7.25h6v1.5H7v-1.5zm0 3h6v1.5H7v-1.5zm0 3h4v1.5H7v-1.5z',
    certificates:
        'M10 2.5a4.5 4.5 0 100 9 4.5 4.5 0 000-9zM6.8 12.7l-1.55 4.1a.6.6 0 00.9.68L10 15.7l3.85 1.78a.6.6 0 00.9-.68l-1.55-4.1A5.97 5.97 0 0110 13c-1.16 0-2.24-.25-3.2-.7z',
    site: 'M4 5.5A1.5 1.5 0 015.5 4H10v5H4V5.5zM4 11h6v5H5.5A1.5 1.5 0 014 14.5V11zm8-7h2.5A1.5 1.5 0 0116 5.5V10h-4V4zm0 8h4v2.5a1.5 1.5 0 01-1.5 1.5H12v-4z',
    activity:
        'M3.5 5.75A.75.75 0 014.25 5h11.5a.75.75 0 010 1.5H4.25a.75.75 0 01-.75-.75zm0 4A.75.75 0 014.25 9h11.5a.75.75 0 010 1.5H4.25a.75.75 0 01-.75-.75zm0 4a.75.75 0 01.75-.75h7.5a.75.75 0 010 1.5h-7.5a.75.75 0 01-.75-.75z',
    users: 'M10 2.75a3.25 3.25 0 110 6.5 3.25 3.25 0 010-6.5zM4.5 15.1A5.5 5.5 0 0110 12.5a5.5 5.5 0 015.5 2.6c.2.35-.05.9-.5.9h-10c-.45 0-.7-.55-.5-.9z',
    learners: 'M7 3.5a2.75 2.75 0 110 5.5 2.75 2.75 0 010-5.5zM13.5 5a2.25 2.25 0 110 4.5 2.25 2.25 0 010-4.5zM2.5 15.2c0-2.35 2-4.2 4.5-4.2s4.5 1.85 4.5 4.2c0 .45-.35.8-.8.8H3.3a.8.8 0 01-.8-.8zM12.7 16a2.3 2.3 0 00.3-.8c0-1.3-.5-2.45-1.3-3.35.55-.2 1.15-.35 1.8-.35 2.2 0 4 1.55 4 3.5 0 .55-.45 1-1 1h-3.8z',
    roles: 'M10 2l6.5 2.6v4.6c0 4-2.75 7.3-6.5 8.8-3.75-1.5-6.5-4.8-6.5-8.8V4.6L10 2zm0 4a2 2 0 100 4 2 2 0 000-4zm-3 7.4c.75-1.05 1.8-1.65 3-1.65s2.25.6 3 1.65c-.8.9-1.85 1.6-3 2.05-1.15-.45-2.2-1.15-3-2.05z',
    schools: 'M10 2.5l8 3.75-8 3.75-8-3.75 8-3.75zM4.5 9.1v3.9c0 1.1 2.46 2.75 5.5 2.75s5.5-1.65 5.5-2.75V9.1L10 11.6 4.5 9.1zM17 7v5.5h1.5V7H17z',
    requests: 'M4.5 3A1.5 1.5 0 003 4.5v11A1.5 1.5 0 004.5 17h11a1.5 1.5 0 001.5-1.5v-11A1.5 1.5 0 0015.5 3h-11zm9.03 4.78a.75.75 0 00-1.06-1.06L9 10.19 7.53 8.72a.75.75 0 00-1.06 1.06l2 2a.75.75 0 001.06 0l4-4z',
    jobs: 'M7.5 3.5A1.5 1.5 0 006 5v1H4.5A1.5 1.5 0 003 7.5v7A1.5 1.5 0 004.5 16h11a1.5 1.5 0 001.5-1.5v-7A1.5 1.5 0 0015.5 6H14V5a1.5 1.5 0 00-1.5-1.5h-5zM12.5 6V5h-5v1h5z',
    profile:
        'M10 2.75a3.25 3.25 0 110 6.5 3.25 3.25 0 010-6.5zM4.75 16.25c0-2.9 2.35-5.25 5.25-5.25s5.25 2.35 5.25 5.25c0 .41-.34.75-.75.75H5.5a.75.75 0 01-.75-.75z',
    attendance:
        'M6.5 3.75A.75.75 0 017.25 3h5.5a.75.75 0 01.75.75V5h1.75A1.75 1.75 0 0117 6.75v8.5A1.75 1.75 0 0115.25 17h-10.5A1.75 1.75 0 013 15.25v-8.5A1.75 1.75 0 014.75 5H6.5V3.75zM8 5h4V4.5H8V5zm-.5 4.25a.75.75 0 000 1.5h5a.75.75 0 000-1.5h-5zm0 3a.75.75 0 000 1.5h3.5a.75.75 0 000-1.5H7.5z',
    logout:
        'M3 4.25A2.25 2.25 0 015.25 2h5.5A2.25 2.25 0 0113 4.25v2a.75.75 0 01-1.5 0v-2a.75.75 0 00-.75-.75h-5.5a.75.75 0 00-.75.75v11.5c0 .414.336.75.75.75h5.5a.75.75 0 00.75-.75v-2a.75.75 0 011.5 0v2A2.25 2.25 0 0110.75 18h-5.5A2.25 2.25 0 013 15.75V4.25zm12.53 4.22a.75.75 0 010 1.06l-2.25 2.25a.75.75 0 11-1.06-1.06l.97-.97H8.75a.75.75 0 010-1.5h4.44l-.97-.97a.75.75 0 011.06-1.06l2.25 2.25z',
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
        finances: 'portal.section.finances',
        reports: 'portal.section.reports',
        users: 'portal.section.users',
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
        'finances',
        'reports',
        'users',
        'content',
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
</script>

<template>
    <div class="min-h-screen overflow-x-hidden bg-vx-bg text-vx-ink" :dir="direction">
        <!-- Desktop sidebar -->
        <aside
            class="fixed inset-y-0 z-30 hidden flex-col border-vx-line/20 text-vx-ink transition-[width] duration-300 ease-out lg:flex ltr:left-0 ltr:border-r rtl:right-0 rtl:border-l"
            :class="[accent.sidebar, collapsed ? 'w-[4.75rem]' : 'w-64']"
        >
            <div class="flex h-16 shrink-0 items-center gap-3 border-b border-vx-line/15" :class="collapsed ? 'justify-center px-2' : 'px-5'">
                <Link :href="route('home')" class="h-10 w-10 shrink-0 overflow-hidden rounded-full ring-1 ring-vx-accent/50" :title="title">
                    <ApplicationLogo />
                </Link>
                <div v-if="!collapsed" class="min-w-0 flex-1">
                    <p class="font-display text-lg font-medium uppercase leading-none tracking-[0.25em] rtl:tracking-normal">Vertex</p>
                    <p class="mt-1 truncate font-mono text-[0.6rem] uppercase tracking-[0.18em] text-vx-accent rtl:tracking-normal">{{ title }}</p>
                </div>
            </div>

            <nav class="vx-sidebar-scroll flex-1 overflow-y-auto overscroll-contain py-4" :class="collapsed ? 'px-2' : 'px-3'">
                <section v-for="group in groupedLinks" :key="group.key" class="mb-4 last:mb-0">
                    <p
                        v-if="group.heading && !collapsed"
                        class="truncate px-3 pb-1.5 text-[0.6rem] font-semibold uppercase tracking-[0.2em] text-vx-accent/80 rtl:tracking-normal"
                    >
                        {{ group.heading }}
                    </p>
                    <div v-else-if="collapsed && group.heading" class="mx-auto mb-2 h-px w-6 bg-vx-line/25" />
                    <div class="space-y-0.5">
                        <Link
                            v-for="link in group.items"
                            :key="link.href"
                            :href="link.href"
                            :title="collapsed ? link.label : undefined"
                            class="group relative flex items-center gap-3 rounded-xl text-sm font-medium transition-colors duration-150"
                            :class="[
                                collapsed ? 'justify-center px-0 py-2' : 'px-2.5 py-2',
                                isActive(link.match) ? 'bg-vx-accent/15 text-vx-accent' : 'text-vx-muted hover:bg-vx-elevated/55 hover:text-vx-ink',
                            ]"
                        >
                            <span
                                v-if="isActive(link.match)"
                                class="absolute inset-y-1.5 w-[3px] rounded-full bg-vx-accent ltr:-left-3 rtl:-right-3"
                                :class="collapsed ? 'ltr:-left-2 rtl:-right-2' : ''"
                                aria-hidden="true"
                            />
                            <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg">
                                <svg viewBox="0 0 20 20" fill="currentColor" class="h-[1.15rem] w-[1.15rem]" aria-hidden="true">
                                    <path fill-rule="evenodd" clip-rule="evenodd" :d="sidebarIconPaths[link.icon] || sidebarIconPaths.overview" />
                                </svg>
                            </span>
                            <span v-if="!collapsed" class="truncate">{{ link.label }}</span>
                            <span
                                v-if="link.badge"
                                class="flex h-5 min-w-5 items-center justify-center rounded-full bg-rose-500 px-1.5 text-[0.65rem] font-bold text-white"
                                :class="collapsed ? 'absolute -top-0.5 ltr:right-1 rtl:left-1' : 'ms-auto'"
                            >
                                {{ link.badge }}
                            </span>
                        </Link>
                    </div>
                </section>
            </nav>

            <div class="shrink-0 border-t border-vx-line/15 p-3">
                <Link
                    :href="profileHref"
                    class="flex items-center gap-3 rounded-xl p-1.5 transition hover:bg-vx-elevated/55"
                    :class="[isActive(profileMatch) ? 'bg-vx-elevated/55 ring-1 ring-vx-accent/40' : '', collapsed ? 'justify-center' : '']"
                    :title="collapsed ? page.props.auth.user.name : undefined"
                >
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-vx-accent/15 text-xs font-bold text-vx-accent">
                        <img v-if="page.props.auth.user.photo_url" :src="page.props.auth.user.photo_url" :alt="page.props.auth.user.name" class="h-full w-full object-cover" />
                        <span v-else>{{ initials }}</span>
                    </span>
                    <span v-if="!collapsed" class="min-w-0 flex-1 text-start">
                        <span class="block truncate text-sm font-semibold text-vx-ink">{{ page.props.auth.user.name }}</span>
                        <span class="block truncate text-[0.7rem] text-vx-muted">{{ page.props.auth.user.role_label }}</span>
                    </span>
                </Link>
                <div class="mt-2 flex items-center gap-1" :class="collapsed ? 'flex-col' : ''">
                    <button
                        type="button"
                        class="inline-flex h-9 flex-1 items-center justify-center rounded-lg text-xs font-bold text-vx-muted transition hover:bg-vx-elevated/55 hover:text-vx-ink"
                        :class="collapsed ? 'w-9 flex-none' : ''"
                        :title="t('nav.language')"
                        @click="setLocale(locale === 'ar' ? 'en' : 'ar')"
                    >
                        {{ locale === 'ar' ? 'EN' : 'ع' }}
                    </button>
                    <button
                        type="button"
                        class="inline-flex h-9 flex-1 items-center justify-center rounded-lg text-vx-muted transition hover:bg-vx-elevated/55 hover:text-vx-ink"
                        :class="collapsed ? 'w-9 flex-none' : ''"
                        :title="t('nav.appearance')"
                        @click="setPreference(theme === 'dark' ? 'light' : 'dark')"
                    >
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                            <path v-if="theme === 'dark'" stroke-linecap="round" stroke-linejoin="round" d="M12 3v1.5M12 19.5V21M4.2 4.2l1.1 1.1M18.7 18.7l1.1 1.1M3 12h1.5M19.5 12H21M4.2 19.8l1.1-1.1M18.7 5.3l1.1-1.1M12 7.5a4.5 4.5 0 100 9 4.5 4.5 0 000-9z" />
                            <path v-else stroke-linecap="round" stroke-linejoin="round" d="M20.4 14.6A8.5 8.5 0 019.4 3.6 8.5 8.5 0 1020.4 14.6z" />
                        </svg>
                    </button>
                    <Link
                        :href="route('logout')"
                        method="post"
                        as="button"
                        class="inline-flex h-9 flex-1 items-center justify-center rounded-lg text-vx-muted transition hover:bg-rose-600/15 hover:text-rose-500"
                        :class="collapsed ? 'w-9 flex-none' : ''"
                        :title="t('nav.logout')"
                    >
                        <svg viewBox="0 0 20 20" fill="currentColor" class="h-4 w-4 rtl:rotate-180" aria-hidden="true">
                            <path fill-rule="evenodd" clip-rule="evenodd" :d="sidebarIconPaths.logout" />
                        </svg>
                    </Link>
                    <button
                        type="button"
                        class="inline-flex h-9 flex-1 items-center justify-center rounded-lg text-vx-muted transition hover:bg-vx-elevated/55 hover:text-vx-ink"
                        :class="collapsed ? 'w-9 flex-none' : ''"
                        :title="collapsed ? t('nav.sidebar_expand') : t('nav.sidebar_collapse')"
                        :aria-label="collapsed ? t('nav.sidebar_expand') : t('nav.sidebar_collapse')"
                        @click="toggleCollapsed"
                    >
                        <svg class="h-4 w-4 transition-transform" :class="collapsed ? 'rotate-180 rtl:rotate-0' : 'rtl:rotate-180'" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11 17l-5-5 5-5m7 10l-5-5 5-5" />
                        </svg>
                    </button>
                </div>
            </div>
        </aside>

        <!-- Phone / tablet drawer -->
        <Transition enter-from-class="opacity-0" leave-to-class="opacity-0" enter-active-class="transition-opacity duration-300" leave-active-class="transition-opacity duration-200">
            <div v-if="mobileOpen" class="fixed inset-0 z-40 bg-black/55 backdrop-blur-[2px] lg:hidden" aria-hidden="true" @click="mobileOpen = false" />
        </Transition>
        <Transition
            enter-active-class="transition-transform duration-300 ease-out"
            leave-active-class="transition-transform duration-200 ease-in"
            :enter-from-class="direction === 'rtl' ? 'translate-x-full' : '-translate-x-full'"
            :leave-to-class="direction === 'rtl' ? 'translate-x-full' : '-translate-x-full'"
        >
            <aside
                v-if="mobileOpen"
                class="fixed inset-y-0 z-50 flex w-[min(20rem,86vw)] flex-col text-vx-ink shadow-2xl lg:hidden ltr:left-0 rtl:right-0"
                :class="accent.sidebar"
                role="dialog"
                aria-modal="true"
                :aria-label="t('nav.menu')"
            >
                <div class="flex h-16 shrink-0 items-center justify-between gap-3 border-b border-vx-line/15 px-4">
                    <div class="flex min-w-0 items-center gap-3">
                        <span class="h-9 w-9 shrink-0 overflow-hidden rounded-full ring-1 ring-vx-accent/50"><ApplicationLogo /></span>
                        <div class="min-w-0">
                            <p class="font-display text-base font-medium uppercase leading-none tracking-[0.25em] rtl:tracking-normal">Vertex</p>
                            <p class="mt-1 truncate font-mono text-[0.6rem] uppercase tracking-[0.18em] text-vx-accent rtl:tracking-normal">{{ title }}</p>
                        </div>
                    </div>
                    <button type="button" class="inline-flex h-10 w-10 items-center justify-center rounded-lg text-vx-muted transition hover:bg-vx-elevated/55 hover:text-vx-ink" :aria-label="t('nav.close')" @click="mobileOpen = false">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>

                <div class="flex-1 overflow-y-auto overscroll-contain px-3 py-4">
                    <Link :href="profileHref" class="mb-4 flex items-center gap-3 rounded-xl bg-vx-elevated/45 p-2" :class="isActive(profileMatch) ? 'ring-1 ring-vx-accent/40' : ''">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-vx-accent/15 text-xs font-bold text-vx-accent">
                            <img v-if="page.props.auth.user.photo_url" :src="page.props.auth.user.photo_url" :alt="page.props.auth.user.name" class="h-full w-full object-cover" />
                            <span v-else>{{ initials }}</span>
                        </span>
                        <span class="min-w-0 flex-1 text-start">
                            <span class="block truncate text-sm font-semibold">{{ page.props.auth.user.name }}</span>
                            <span class="block truncate text-xs text-vx-muted">{{ page.props.auth.user.email }}</span>
                        </span>
                    </Link>

                    <section v-for="group in groupedLinks" :key="`m-${group.key}`" class="mb-4 last:mb-0">
                        <p v-if="group.heading" class="px-3 pb-1.5 text-[0.6rem] font-semibold uppercase tracking-[0.2em] text-vx-accent/80 rtl:tracking-normal">{{ group.heading }}</p>
                        <div class="space-y-0.5">
                            <Link
                                v-for="link in group.items"
                                :key="link.href"
                                :href="link.href"
                                class="flex min-h-11 items-center gap-3 rounded-xl px-2.5 py-2 text-sm font-medium transition"
                                :class="isActive(link.match) ? 'bg-vx-accent/15 text-vx-accent' : 'text-vx-muted hover:bg-vx-elevated/55 hover:text-vx-ink'"
                            >
                                <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center">
                                    <svg viewBox="0 0 20 20" fill="currentColor" class="h-[1.15rem] w-[1.15rem]" aria-hidden="true">
                                        <path fill-rule="evenodd" clip-rule="evenodd" :d="sidebarIconPaths[link.icon] || sidebarIconPaths.overview" />
                                    </svg>
                                </span>
                                <span class="truncate">{{ link.label }}</span>
                                <span v-if="link.badge" class="ms-auto flex h-5 min-w-5 items-center justify-center rounded-full bg-rose-500 px-1.5 text-[0.65rem] font-bold text-white">{{ link.badge }}</span>
                            </Link>
                        </div>
                    </section>
                </div>

                <div class="shrink-0 border-t border-vx-line/15 px-4 py-4">
                    <SidebarAccountPanel />
                </div>
            </aside>
        </Transition>

        <!-- Page -->
        <div class="min-w-0 transition-[margin] duration-300 ease-out" :class="collapsed ? 'lg:ms-[4.75rem]' : 'lg:ms-64'">
            <ImpersonationBanner />
            <ProfileReminderBanner v-if="portal === 'student'" />

            <nav class="sticky top-0 z-20 border-b border-vx-line/20 bg-vx-surface/90 backdrop-blur lg:static lg:bg-vx-surface lg:backdrop-blur-none">
                <div class="flex min-h-14 items-center justify-between gap-3 px-4 py-2 sm:min-h-16 sm:px-6 lg:px-8">
                    <div class="flex min-w-0 flex-1 items-center gap-3 lg:hidden">
                        <button
                            type="button"
                            class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-vx-line/30 text-vx-ink transition hover:bg-vx-elevated/60"
                            :aria-expanded="mobileOpen"
                            :aria-label="t('nav.menu')"
                            @click="mobileOpen = true"
                        >
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h10" /></svg>
                        </button>
                        <span class="h-8 w-8 shrink-0 overflow-hidden rounded-full"><ApplicationLogo /></span>
                        <p class="truncate font-display text-base font-medium text-vx-ink sm:text-lg">{{ title }}</p>
                    </div>

                    <div class="hidden min-w-0 lg:flex lg:items-center lg:gap-3">
                        <span class="shrink-0 rounded-sm px-2.5 py-1 text-[0.65rem] font-semibold uppercase tracking-[0.16em]" :class="accent.chip">
                            {{ page.props.auth.user.role_label }}
                        </span>
                        <p class="truncate text-sm text-vx-muted">{{ page.props.auth.user.name }}</p>
                    </div>

                    <Link :href="profileHref" class="flex h-9 w-9 shrink-0 items-center justify-center overflow-hidden rounded-full bg-vx-accent/15 text-xs font-bold text-vx-accent lg:hidden" :aria-label="t('nav.profile')">
                        <img v-if="page.props.auth.user.photo_url" :src="page.props.auth.user.photo_url" alt="" class="h-full w-full object-cover" />
                        <span v-else>{{ initials }}</span>
                    </Link>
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
    </div>
</template>
