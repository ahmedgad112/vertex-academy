<script setup>
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
import LanguageSwitcher from '@/Components/LanguageSwitcher.vue';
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

const isActive = (match) => route().current(match);
</script>

<template>
    <div class="min-h-screen bg-vx-bg text-vx-ink" :dir="direction">
        <div class="lg:flex">
            <aside
                class="hidden w-72 shrink-0 flex-col text-vx-ink lg:flex lg:min-h-screen ltr:border-e rtl:border-s border-vx-line/20"
                :class="accent.sidebar"
            >
                <div class="flex items-center gap-3 border-b border-vx-line/20 px-6 py-6">
                    <span class="h-11 w-11 overflow-hidden rounded-full ring-1 ring-vx-accent/50">
                        <ApplicationLogo />
                    </span>
                    <div>
                        <p class="font-display text-xl font-medium uppercase leading-none tracking-[0.25em] rtl:tracking-normal">Vertex</p>
                        <p class="mt-1.5 font-mono text-[0.62rem] uppercase tracking-[0.18em] text-vx-accent rtl:tracking-normal">
                            {{ title }}
                        </p>
                    </div>
                </div>

                <nav class="flex-1 space-y-1 px-4 py-6">
                    <Link
                        v-for="link in links"
                        :key="link.href"
                        :href="link.href"
                        class="flex items-center rounded-md px-3 py-2.5 text-sm transition"
                        :class="
                            isActive(link.match)
                                ? 'bg-vx-accent/15 text-vx-accent'
                                : 'text-vx-muted hover:bg-vx-elevated hover:text-vx-ink'
                        "
                    >
                        {{ link.label }}
                    </Link>
                </nav>

                <div class="border-t border-vx-line/20 px-6 py-5">
                    <Link
                        :href="route('home')"
                        class="text-xs uppercase tracking-[0.18em] text-vx-accent transition hover:text-vx-accent-hover rtl:tracking-normal"
                    >
                        <span aria-hidden="true" class="inline-block rtl:rotate-180">←</span>
                        {{ t('nav.public_site') }}
                    </Link>
                </div>
            </aside>

            <div class="min-w-0 flex-1">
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
                            <ThemeToggle />`n                            <LanguageSwitcher />

                            <Dropdown align="right" width="48">
                                <template #trigger>
                                    <button
                                        type="button"
                                        class="inline-flex h-9 items-center rounded-md border border-vx-line/30 px-3 text-sm font-medium text-vx-ink transition hover:border-vx-accent"
                                    >
                                        {{ t('nav.account') }}
                                    </button>
                                </template>
                                <template #content>
                                    <DropdownLink :href="route('profile.edit')">{{ t('nav.profile') }}</DropdownLink>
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

                    <div v-if="mobileOpen" class="border-t border-vx-line/20 px-4 py-3 lg:hidden">
                        <Link
                            v-for="link in links"
                            :key="link.href"
                            :href="link.href"
                            class="block rounded-md px-3 py-2 text-sm text-vx-ink"
                            @click="mobileOpen = false"
                        >
                            {{ link.label }}
                        </Link>
                    </div>
                </nav>

                <header v-if="$slots.header" class="border-b border-vx-line/20 bg-vx-surface/60">
                    <div class="px-4 py-6 sm:px-6 lg:px-8">
                        <slot name="header" />
                    </div>
                </header>

                <main>
                    <slot />
                </main>
            </div>
        </div>
    </div>
</template>
