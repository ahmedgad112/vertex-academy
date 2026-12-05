<script setup>
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
import ImpersonationBanner from '@/Components/ImpersonationBanner.vue';
import LanguageSwitcher from '@/Components/LanguageSwitcher.vue';
import SidebarAccountPanel from '@/Components/SidebarAccountPanel.vue';
import ThemeToggle from '@/Components/ThemeToggle.vue';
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
    certificates:
        'M10 2.5a4.5 4.5 0 100 9 4.5 4.5 0 000-9zM6.8 12.7l-1.55 4.1a.6.6 0 00.9.68L10 15.7l3.85 1.78a.6.6 0 00.9-.68l-1.55-4.1A5.97 5.97 0 0110 13c-1.16 0-2.24-.25-3.2-.7z',
    site: 'M4 5.5A1.5 1.5 0 015.5 4H10v5H4V5.5zM4 11h6v5H5.5A1.5 1.5 0 014 14.5V11zm8-7h2.5A1.5 1.5 0 0116 5.5V10h-4V4zm0 8h4v2.5a1.5 1.5 0 01-1.5 1.5H12v-4z',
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

    const heading = (key) => {
        if (key === 'academy') {
            return t('portal.section.academy');
        }

        if (key === 'learning') {
            return t('portal.section.learning');
        }

        if (key === 'management') {
            return t('portal.section.management');
        }

        if (key === 'account') {
            return t('portal.section.account');
        }

        return '';
    };

    return [...byGroup.entries()].map(([key, items]) => ({ key, heading: heading(key), items }));
});

const profileHref = computed(() =>
    ['student', 'instructor'].includes(props.portal) ? route(`${props.portal}.profile.edit`) : route('profile.edit'),
);
</script>

<template>
    <div class="min-h-screen bg-vx-bg text-vx-ink lg:h-screen lg:overflow-hidden" :dir="direction">
        <ImpersonationBanner />
        <div class="lg:flex lg:h-full">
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
                        v-if="portal === 'admin'"
                        :href="profileHref"
                        class="mt-4 flex items-center gap-3 rounded-2xl bg-vx-elevated/55 px-2.5 py-2 transition hover:bg-vx-elevated/75"
                        :class="isActive('profile.*') ? 'ring-1 ring-vx-accent/40' : ''"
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
                    <SidebarAccountPanel v-if="portal === 'admin'" />

                    <Link
                        v-else
                        :href="route('home')"
                        class="text-xs uppercase tracking-[0.18em] text-vx-accent transition hover:text-vx-accent-hover rtl:tracking-normal"
                    >
                        <span aria-hidden="true" class="inline-block rtl:rotate-180">←</span>
                        {{ t('nav.public_site') }}
                    </Link>
                </div>
            </aside>

            <div class="min-w-0 flex-1 lg:flex lg:h-screen lg:flex-col lg:overflow-hidden ltr:lg:ml-72 rtl:lg:mr-72">
                <nav class="border-b border-vx-line/20 bg-vx-surface">
                    <div class="flex h-16 items-center justify-between px-4 sm:px-6 lg:px-8">
                        <div class="flex items-center gap-3 lg:hidden">
                            <span class="h-9 w-9 overflow-hidden rounded-full">
                                <ApplicationLogo />
                            </span>
                            <p class="font-display text-lg font-medium text-vx-ink">{{ title }}</p>
                        </div>

                        <div class="hidden lg:flex lg:items-center lg:gap-3">
                            <span
                                class="rounded-sm px-2.5 py-1 text-[0.65rem] font-semibold uppercase tracking-[0.16em]"
                                :class="accent.chip"
                            >
                                {{ page.props.auth.user.role_label }}
                            </span>
                            <p class="text-sm text-vx-muted">
                                {{ page.props.auth.user.name }}
                            </p>
                        </div>

                        <div class="flex items-center gap-2">
                            <template v-if="portal !== 'admin'">
                                <ThemeToggle />
                                <LanguageSwitcher />
                            </template>

                            <Dropdown v-if="portal !== 'admin'" align="right" width="48">
                                <template #trigger>
                                    <button
                                        type="button"
                                        class="inline-flex h-9 w-9 items-center justify-center rounded-full border border-vx-line/30 text-vx-ink transition hover:border-vx-accent hover:bg-vx-accent/10 hover:text-vx-accent"
                                        :class="isActive('profile.*') ? 'border-vx-accent/50 bg-vx-accent/10 text-vx-accent' : ''"
                                        :title="t('nav.account')"
                                        :aria-label="t('nav.account')"
                                    >
                                        <svg viewBox="0 0 20 20" fill="currentColor" class="h-5 w-5" aria-hidden="true">
                                            <path fill-rule="evenodd" clip-rule="evenodd" :d="sidebarIconPaths.profile" />
                                        </svg>
                                    </button>
                                </template>
                                <template #content>
                                    <DropdownLink :href="profileHref">{{ t('nav.profile') }}</DropdownLink>
                                    <DropdownLink :href="route('logout')" method="post" as="button">
                                        {{ t('nav.logout') }}
                                    </DropdownLink>
                                </template>
                            </Dropdown>

                            <button
                                type="button"
                                class="inline-flex h-9 w-9 items-center justify-center rounded-md border border-vx-line/30 text-vx-ink lg:hidden"
                                @click="mobileOpen = !mobileOpen"
                            >
                                <span class="sr-only">Menu</span>
                                ☰
                            </button>
                        </div>
                    </div>

                    <div v-if="mobileOpen" class="space-y-3 border-t border-vx-line/20 px-4 py-3 lg:hidden">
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
                                class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition"
                                :class="
                                    isActive(link.match)
                                        ? 'bg-vx-accent/12 text-vx-accent'
                                        : 'text-vx-ink hover:bg-vx-elevated/60'
                                "
                                @click="mobileOpen = false"
                            >
                                <span
                                    class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-vx-line/25"
                                >
                                    <svg viewBox="0 0 20 20" fill="currentColor" class="h-4 w-4" aria-hidden="true">
                                        <path
                                            fill-rule="evenodd"
                                            clip-rule="evenodd"
                                            :d="sidebarIconPaths[link.icon] || sidebarIconPaths.overview"
                                        />
                                    </svg>
                                </span>
                                {{ link.label }}
                            </Link>
                        </section>

                        <div v-if="portal === 'admin'" class="space-y-3 border-t border-vx-line/20 pt-3">
                            <Link
                                :href="profileHref"
                                class="inline-flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm text-vx-ink hover:bg-vx-elevated/60"
                                @click="mobileOpen = false"
                            >
                                <span class="inline-flex h-8 w-8 items-center justify-center rounded-full border border-vx-line/25">
                                    <svg viewBox="0 0 20 20" fill="currentColor" class="h-4 w-4" aria-hidden="true">
                                        <path fill-rule="evenodd" clip-rule="evenodd" :d="sidebarIconPaths.profile" />
                                    </svg>
                                </span>
                                {{ t('nav.profile') }}
                            </Link>
                            <div @click="mobileOpen = false">
                                <SidebarAccountPanel />
                            </div>
                        </div>
                    </div>
                </nav>

                <header v-if="$slots.header" class="border-b border-vx-line/20 bg-vx-surface/60">
                    <div class="px-4 py-6 sm:px-6 lg:px-8">
                        <slot name="header" />
                    </div>
                </header>

                <main class="lg:flex-1 lg:overflow-y-auto">
                    <slot />
                </main>
            </div>
        </div>
    </div>
</template>
