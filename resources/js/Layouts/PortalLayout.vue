<script setup>
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import ImpersonationBanner from '@/Components/ImpersonationBanner.vue';
import ProfileReminderBanner from '@/Components/ProfileReminderBanner.vue';
import SidebarAccountPanel from '@/Components/SidebarAccountPanel.vue';
import { useLang } from '@/Composables/useLang';
import { Link, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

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
    <!--
      Document-level scroll (no h-screen / overflow-hidden shell) so:
      - the top student name bar scrolls away instead of staying pinned
      - full-page screenshot tools can capture the whole page
    -->
    <div class="min-h-screen overflow-x-hidden bg-vx-bg text-vx-ink" :dir="direction">
        <div class="lg:flex">
            <aside
                class="hidden w-72 shrink-0 flex-col text-vx-ink lg:fixed lg:inset-y-0 ltr:lg:left-0 rtl:lg:right-0 lg:flex lg:h-screen lg:overflow-y-auto ltr:border-e rtl:border-s border-vx-line/20"
                :class="accent.sidebar"
            >
                <div class="border-b border-vx-line/20 px-6 py-6">
                    <div class="flex items-center gap-3">
                        <span class="h-11 w-11 shrink-0 overflow-hidden rounded-full ring-1 ring-vx-accent/50">
                            <ApplicationLogo />
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="font-display text-xl font-medium uppercase leading-none tracking-[0.25em] rtl:tracking-normal">Vertex</p>
                            <p class="mt-1.5 font-mono text-[0.62rem] uppercase tracking-[0.18em] text-vx-accent rtl:tracking-normal">
                                {{ title }}
                            </p>
                        </div>
                    </div>

                    <Link
                        :href="profileHref"
                        class="mt-4 flex items-center gap-3 rounded-2xl bg-vx-elevated/55 px-2.5 py-2 transition hover:bg-vx-elevated/75"
                        :class="isActive(profileMatch) ? 'ring-1 ring-vx-accent/40' : ''"
                        :aria-label="t('nav.profile')"
                    >
                        <span class="h-11 w-11 shrink-0 overflow-hidden rounded-xl bg-vx-band ring-1 ring-vx-line/25">
                            <img
                                v-if="page.props.auth.user.photo_url"
                                :src="page.props.auth.user.photo_url"
                                :alt="page.props.auth.user.name"
                                class="h-full w-full object-cover"
                            />
                            <span
                                v-else
                                class="inline-flex h-full w-full items-center justify-center text-vx-muted"
                                aria-hidden="true"
                            >
                                <svg viewBox="0 0 20 20" fill="currentColor" class="h-5 w-5">
                                    <path fill-rule="evenodd" clip-rule="evenodd" :d="sidebarIconPaths.profile" />
                                </svg>
                            </span>
                        </span>
                        <span class="min-w-0 flex-1 text-start">
                            <span class="block truncate text-sm font-semibold text-vx-ink">
                                {{ page.props.auth.user.name }}
                            </span>
                            <span class="mt-0.5 block truncate text-xs text-vx-muted">
                                {{ page.props.auth.user.email }}
                            </span>
                        </span>
                    </Link>
                </div>

                <nav class="flex-1 px-4 py-6">
                    <section
                        v-for="(group, index) in groupedLinks"
                        :key="group.key"
                        class="py-3"
                        :class="index < groupedLinks.length - 1 ? 'border-b border-vx-line/15' : ''"
                    >
                        <p
                            v-if="group.heading"
                            class="px-2 pb-2 text-[0.62rem] font-semibold uppercase tracking-[0.2em] text-vx-accent/85 rtl:tracking-normal"
                        >
                            {{ group.heading }}
                        </p>
                        <div class="space-y-1">
                            <Link
                                v-for="link in group.items"
                                :key="link.href"
                                :href="link.href"
                                class="group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition-all duration-200"
                                :class="
                                    isActive(link.match)
                                        ? 'bg-vx-accent/12 text-vx-accent shadow-[0_0_0_1px_rgb(var(--vx-accent)/0.15)]'
                                        : 'text-vx-muted hover:bg-vx-elevated/55 hover:text-vx-ink'
                                "
                            >
                                <span
                                    class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border transition-all duration-200"
                                    :class="
                                        isActive(link.match)
                                            ? 'border-vx-accent/50 bg-vx-accent/12 text-vx-accent'
                                            : 'border-vx-line/30 text-vx-muted/95 group-hover:border-vx-line/45 group-hover:text-vx-ink'
                                    "
                                >
                                    <svg
                                        viewBox="0 0 20 20"
                                        fill="currentColor"
                                        class="h-5 w-5"
                                        aria-hidden="true"
                                    >
                                        <path
                                            fill-rule="evenodd"
                                            clip-rule="evenodd"
                                            :d="sidebarIconPaths[link.icon] || sidebarIconPaths.overview"
                                        />
                                    </svg>
                                </span>
                                <span class="truncate">{{ link.label }}</span>
                            </Link>
                        </div>
                    </section>
                </nav>

                <div class="border-t border-vx-line/20 px-4 py-4">
                    <SidebarAccountPanel />
                </div>
            </aside>

            <div class="min-w-0 flex-1 ltr:lg:ml-72 rtl:lg:mr-72">
                <ImpersonationBanner />
                <ProfileReminderBanner v-if="portal === 'student'" />

                <nav class="border-b border-vx-line/20 bg-vx-surface">
                    <div class="flex min-h-14 items-center justify-between gap-3 px-4 py-2 sm:min-h-16 sm:px-6 lg:px-8">
                        <div class="flex min-w-0 flex-1 items-center gap-3 lg:hidden">
                            <span class="h-9 w-9 shrink-0 overflow-hidden rounded-full">
                                <ApplicationLogo />
                            </span>
                            <p class="truncate font-display text-base font-medium text-vx-ink sm:text-lg">{{ title }}</p>
                        </div>

                        <div class="hidden min-w-0 lg:flex lg:items-center lg:gap-3">
                            <span
                                class="shrink-0 rounded-sm px-2.5 py-1 text-[0.65rem] font-semibold uppercase tracking-[0.16em]"
                                :class="accent.chip"
                            >
                                {{ page.props.auth.user.role_label }}
                            </span>
                            <p class="truncate text-sm text-vx-muted">
                                {{ page.props.auth.user.name }}
                            </p>
                        </div>

                        <div class="flex shrink-0 items-center gap-2">
                            <button
                                type="button"
                                class="inline-flex h-10 w-10 items-center justify-center rounded-md border border-vx-line/30 text-vx-ink lg:hidden"
                                :aria-expanded="mobileOpen"
                                @click="mobileOpen = !mobileOpen"
                            >
                                <span class="sr-only">{{ t('nav.menu') }}</span>
                                ☰
                            </button>
                        </div>
                    </div>

                    <div
                        v-if="mobileOpen"
                        class="max-h-[min(75vh,36rem)] space-y-3 overflow-y-auto overscroll-contain border-t border-vx-line/20 px-4 py-3 lg:hidden"
                    >
                        <Link
                            :href="profileHref"
                            class="flex items-center gap-3 rounded-2xl bg-vx-elevated/55 px-2.5 py-2 transition hover:bg-vx-elevated/75"
                            :class="isActive(profileMatch) ? 'ring-1 ring-vx-accent/40' : ''"
                            @click="mobileOpen = false"
                        >
                            <span class="h-11 w-11 shrink-0 overflow-hidden rounded-xl bg-vx-band ring-1 ring-vx-line/25">
                                <img
                                    v-if="page.props.auth.user.photo_url"
                                    :src="page.props.auth.user.photo_url"
                                    :alt="page.props.auth.user.name"
                                    class="h-full w-full object-cover"
                                />
                                <span
                                    v-else
                                    class="inline-flex h-full w-full items-center justify-center text-vx-muted"
                                    aria-hidden="true"
                                >
                                    <svg viewBox="0 0 20 20" fill="currentColor" class="h-5 w-5">
                                        <path fill-rule="evenodd" clip-rule="evenodd" :d="sidebarIconPaths.profile" />
                                    </svg>
                                </span>
                            </span>
                            <span class="min-w-0 flex-1 text-start">
                                <span class="block truncate text-sm font-semibold text-vx-ink">
                                    {{ page.props.auth.user.name }}
                                </span>
                                <span class="mt-0.5 block truncate text-xs text-vx-muted">
                                    {{ page.props.auth.user.email }}
                                </span>
                            </span>
                        </Link>

                        <section v-for="group in groupedLinks" :key="`mobile-${group.key}`">
                            <p
                                v-if="group.heading"
                                class="px-3 pb-1 text-[0.62rem] font-semibold uppercase tracking-[0.18em] text-vx-muted rtl:tracking-normal"
                            >
                                {{ group.heading }}
                            </p>
                            <Link
                                v-for="link in group.items"
                                :key="link.href"
                                :href="link.href"
                                class="flex min-h-11 items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition"
                                :class="
                                    isActive(link.match)
                                        ? 'bg-vx-accent/12 text-vx-accent'
                                        : 'text-vx-ink hover:bg-vx-elevated/60'
                                "
                                @click="mobileOpen = false"
                            >
                                <span
                                    class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-vx-line/25"
                                >
                                    <svg viewBox="0 0 20 20" fill="currentColor" class="h-4 w-4" aria-hidden="true">
                                        <path
                                            fill-rule="evenodd"
                                            clip-rule="evenodd"
                                            :d="sidebarIconPaths[link.icon] || sidebarIconPaths.overview"
                                        />
                                    </svg>
                                </span>
                                <span class="truncate">{{ link.label }}</span>
                            </Link>
                        </section>

                        <div class="space-y-3 border-t border-vx-line/20 pt-3" @click="mobileOpen = false">
                            <SidebarAccountPanel />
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
        </div>
    </div>
</template>
