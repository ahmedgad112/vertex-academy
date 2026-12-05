<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import ImpersonationBanner from '@/Components/ImpersonationBanner.vue';
import LanguageSwitcher from '@/Components/LanguageSwitcher.vue';
import ThemeToggle from '@/Components/ThemeToggle.vue';
import { useLang } from '@/Composables/useLang';
import { Link, usePage } from '@inertiajs/vue3';

defineProps({
    canLogin: Boolean,
    canRegister: Boolean,
});

const page = usePage();
const { t, direction } = useLang();
const mobileOpen = ref(false);
const moreOpen = ref(false);
const moreMenuRef = ref(null);

const primaryLinks = computed(() => [
    { label: t('nav.about'), href: '/#about', active: false },
    { label: t('nav.schools'), href: '/schools', active: page.url.startsWith('/schools') },
    { label: t('nav.courses'), href: '/courses', active: page.url.startsWith('/courses') },
    { label: t('nav.programs'), href: '/#programs', active: false },
    { label: t('nav.leadership'), href: '/#leadership', active: false },
]);

const moreLinks = computed(() => [
    { label: t('nav.graduates'), href: '/graduates', active: page.url.startsWith('/graduates') },
    { label: t('nav.contact'), href: '/#contact', active: false },
    { label: t('nav.news'), href: '/#news', active: false },
]);

const moreHasActive = computed(() => moreLinks.value.some((link) => link.active));

const closeMenus = () => {
    mobileOpen.value = false;
    moreOpen.value = false;
};

const onDocumentClick = (event) => {
    if (!moreMenuRef.value?.contains(event.target)) {
        moreOpen.value = false;
    }
};

const onDocumentKeydown = (event) => {
    if (event.key === 'Escape') {
        moreOpen.value = false;
    }
};

onMounted(() => {
    document.addEventListener('click', onDocumentClick);
    document.addEventListener('keydown', onDocumentKeydown);
});

onBeforeUnmount(() => {
    document.removeEventListener('click', onDocumentClick);
    document.removeEventListener('keydown', onDocumentKeydown);
});
</script>

<template>
    <div class="min-h-screen overflow-x-hidden bg-vx-bg text-vx-ink" :dir="direction">
        <ImpersonationBanner />
        <header class="sticky top-0 z-50 border-b border-vx-line/20 bg-vx-bg/95 backdrop-blur-md">
            <div class="mx-auto flex h-14 w-full max-w-6xl items-center justify-between gap-3 px-4 sm:px-6 lg:px-8">
                <a href="/#top" class="flex min-w-0 items-center gap-3" @click="closeMenus">
                    <span class="h-11 w-11 shrink-0 overflow-hidden rounded-full ring-1 ring-vx-accent/50 sm:h-12 sm:w-12">
                        <ApplicationLogo />
                    </span>
                    <span
                        class="truncate font-display text-lg font-medium uppercase tracking-[0.24em] text-vx-ink sm:text-xl rtl:tracking-normal"
                    >
                        {{ t('brand.name') }}
                    </span>
                </a>

                <nav class="hidden items-center gap-5 lg:flex">
                    <a
                        v-for="link in primaryLinks"
                        :key="link.href"
                        :href="link.href"
                        class="relative py-1 text-base font-semibold transition hover:text-vx-ink"
                        :class="link.active ? 'text-vx-ink' : 'text-vx-muted'"
                    >
                        {{ link.label }}
                        <span
                            v-if="link.active"
                            class="absolute inset-x-0 -bottom-[0.85rem] h-px bg-vx-accent"
                        />
                    </a>

                    <div ref="moreMenuRef" class="relative">
                        <button
                            type="button"
                            class="inline-flex items-center gap-1 py-1 text-base font-semibold transition hover:text-vx-ink"
                            :class="moreOpen || moreHasActive ? 'text-vx-ink' : 'text-vx-muted'"
                            :aria-expanded="moreOpen"
                            aria-haspopup="menu"
                            @click.stop="moreOpen = !moreOpen"
                        >
                            {{ t('nav.more') }}
                            <svg
                                class="h-4 w-4 transition"
                                :class="moreOpen ? 'rotate-180' : ''"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                                aria-hidden="true"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M6 9l6 6 6-6"
                                />
                            </svg>
                            <span
                                v-if="moreHasActive"
                                class="absolute inset-x-0 -bottom-[0.85rem] h-px bg-vx-accent"
                            />
                        </button>

                        <div
                            v-if="moreOpen"
                            role="menu"
                            class="absolute end-0 top-[calc(100%+0.55rem)] z-50 min-w-[12rem] overflow-hidden rounded-md border border-vx-line/25 bg-vx-bg py-1.5 shadow-lg shadow-black/10"
                        >
                            <a
                                v-for="link in moreLinks"
                                :key="link.href"
                                :href="link.href"
                                role="menuitem"
                                class="block px-3.5 py-2 text-base font-semibold transition hover:bg-vx-surface hover:text-vx-accent"
                                :class="link.active ? 'bg-vx-surface text-vx-ink' : 'text-vx-muted'"
                                @click="moreOpen = false"
                            >
                                {{ link.label }}
                            </a>
                        </div>
                    </div>
                </nav>

                <div class="flex items-center gap-1.5 sm:gap-2">
                    <ThemeToggle class="hidden lg:inline-flex" />
                    <LanguageSwitcher class="hidden lg:inline-flex" />

                    <template v-if="page.props.auth.user">
                        <Link
                            :href="route('dashboard')"
                            class="vx-btn vx-btn-sm vx-btn-primary hidden lg:inline-flex"
                        >
                            {{ t('nav.dashboard') }}
                        </Link>
                    </template>
                    <template v-else>
                        <Link
                            v-if="canLogin"
                            :href="route('login')"
                            class="hidden px-2 text-sm font-medium text-vx-muted transition hover:text-vx-ink lg:inline"
                        >
                            {{ t('nav.sign_in') }}
                        </Link>
                        <Link
                            v-if="canRegister"
                            :href="route('register')"
                            class="vx-btn vx-btn-sm vx-btn-primary hidden lg:inline-flex"
                        >
                            {{ t('nav.enroll') }}
                        </Link>
                    </template>

                    <button
                        type="button"
                        class="inline-flex h-8 w-8 items-center justify-center rounded-md border border-vx-line/30 text-vx-ink transition hover:border-vx-accent lg:hidden"
                        :aria-expanded="mobileOpen"
                        :aria-label="t('nav.toggle_menu')"
                        @click="mobileOpen = !mobileOpen"
                    >
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path
                                v-if="!mobileOpen"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="1.8"
                                d="M4 7h16M4 12h16M4 17h16"
                            />
                            <path
                                v-else
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="1.8"
                                d="M6 6l12 12M18 6L6 18"
                            />
                        </svg>
                    </button>
                </div>
            </div>

            <div v-if="mobileOpen" class="border-t border-vx-line/20 bg-vx-bg lg:hidden">
                <div class="mx-auto flex max-w-6xl flex-col gap-0.5 px-4 py-3 sm:px-6">
                    <a
                        v-for="link in primaryLinks"
                        :key="link.href"
                        :href="link.href"
                        class="rounded-md px-3 py-2 text-sm font-medium text-vx-ink transition hover:bg-vx-surface hover:text-vx-accent"
                        @click="closeMenus"
                    >
                        {{ link.label }}
                    </a>

                    <p class="px-3 pb-1 pt-3 text-[0.65rem] font-medium uppercase tracking-[0.18em] text-vx-muted rtl:tracking-normal">
                        {{ t('nav.more') }}
                    </p>
                    <a
                        v-for="link in moreLinks"
                        :key="link.href"
                        :href="link.href"
                        class="rounded-md px-3 py-2 text-sm font-medium text-vx-ink transition hover:bg-vx-surface hover:text-vx-accent"
                        @click="closeMenus"
                    >
                        {{ link.label }}
                    </a>

                    <div class="mt-2 space-y-1 border-t border-vx-line/20 pt-3">
                        <Link
                            v-if="page.props.auth.user"
                            :href="route('dashboard')"
                            class="block rounded-md px-3 py-2 text-sm font-medium text-vx-ink transition hover:bg-vx-surface hover:text-vx-accent"
                            @click="closeMenus"
                        >
                            {{ t('nav.dashboard') }}
                        </Link>
                        <template v-else>
                            <Link
                                v-if="canLogin"
                                :href="route('login')"
                                class="block rounded-md px-3 py-2 text-sm font-medium text-vx-ink transition hover:bg-vx-surface hover:text-vx-accent"
                                @click="closeMenus"
                            >
                                {{ t('nav.sign_in') }}
                            </Link>
                            <Link
                                v-if="canRegister"
                                :href="route('register')"
                                class="block rounded-md px-3 py-2 text-sm font-semibold text-vx-accent transition hover:bg-vx-surface"
                                @click="closeMenus"
                            >
                                {{ t('nav.enroll') }}
                            </Link>
                        </template>

                        <div class="flex items-center gap-2 px-3 pt-2">
                            <ThemeToggle />
                            <LanguageSwitcher />
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <main>
            <slot />
        </main>

        <footer class="vx-on-dark border-t border-vx-line/20 bg-vx-band text-vx-ink">
            <div class="mx-auto grid w-full max-w-6xl gap-10 px-5 py-14 sm:px-8 md:grid-cols-[1.4fr_1fr_1fr]">
                <div>
                    <div class="flex items-center gap-3">
                        <span class="h-11 w-11 overflow-hidden rounded-full ring-1 ring-vx-accent/50">
                            <ApplicationLogo />
                        </span>
                        <span
                            class="font-display text-2xl font-medium uppercase tracking-[0.3em] text-vx-ink rtl:tracking-normal"
                        >
                            {{ t('brand.name') }}
                        </span>
                    </div>
                    <p class="mt-5 max-w-md text-sm leading-relaxed text-vx-muted">
                        {{ t('footer.blurb') }}
                    </p>
                    <p class="vx-mono-label mt-5">{{ t('brand.tagline') }}</p>
                </div>

                <div>
                    <p class="eyebrow">{{ t('footer.explore') }}</p>
                    <ul class="mt-4 space-y-2.5 text-sm text-vx-muted">
                        <li><a href="/#about" class="transition hover:text-vx-accent">{{ t('footer.about') }}</a></li>
                        <li><a href="/schools" class="transition hover:text-vx-accent">{{ t('footer.schools') }}</a></li>
                        <li><a href="/#programs" class="transition hover:text-vx-accent">{{ t('footer.programs') }}</a></li>
                        <li><a href="/#news" class="transition hover:text-vx-accent">{{ t('footer.news') }}</a></li>
                    </ul>
                </div>

                <div>
                    <p class="eyebrow">{{ t('footer.services') }}</p>
                    <ul class="mt-4 space-y-2.5 text-sm text-vx-muted">
                        <li>{{ t('footer.workshops') }}</li>
                        <li>{{ t('footer.webinars') }}</li>
                        <li>{{ t('footer.materials') }}</li>
                        <li>{{ t('footer.accreditation') }}</li>
                    </ul>
                </div>
            </div>
            <div class="border-t border-vx-line/20">
                <div
                    class="mx-auto flex w-full max-w-6xl flex-col gap-2 px-5 py-5 text-xs text-vx-muted sm:flex-row sm:items-center sm:justify-between sm:px-8"
                >
                    <p>{{ t('footer.rights', { year: new Date().getFullYear() }) }}</p>
                    <p class="vx-mono-label !text-[0.62rem]">{{ t('brand.tagline') }}</p>
                </div>
            </div>
        </footer>
    </div>
</template>
