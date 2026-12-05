<script setup>
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import LanguageSwitcher from '@/Components/LanguageSwitcher.vue';
import ThemeToggle from '@/Components/ThemeToggle.vue';
import { useLang } from '@/Composables/useLang';
import { Link } from '@inertiajs/vue3';

const { t, direction } = useLang();
</script>

<template>
    <div
        class="vx-grid-bg relative flex min-h-screen flex-col items-center overflow-x-hidden bg-vx-bg px-3 pb-10 pt-4 sm:px-6 sm:pb-16 sm:pt-6"
        :dir="direction"
    >
        <div
            class="pointer-events-none absolute inset-0"
            style="background: radial-gradient(ellipse 60% 45% at 50% 0%, rgb(var(--vx-accent) / 0.14), transparent 60%);"
        />

        <div class="relative z-10 flex w-full max-w-lg flex-col">
            <div class="mb-4 flex items-center justify-end gap-2 sm:mb-6">
                <ThemeToggle />
                <LanguageSwitcher />
            </div>

            <Link
                :href="route('home')"
                class="mb-6 flex flex-col items-center gap-3 px-1 text-center sm:mb-8 sm:gap-4"
            >
                <span
                    class="h-16 w-16 overflow-hidden rounded-full ring-1 ring-vx-accent/55 ring-offset-2 ring-offset-vx-bg sm:h-20 sm:w-20"
                >
                    <ApplicationLogo />
                </span>
                <div class="w-full min-w-0 space-y-1.5">
                    <p class="break-words font-display text-xl font-medium leading-snug text-vx-ink sm:text-[1.75rem]">
                        {{ t('brand.full') }}
                    </p>
                    <p class="vx-mono-label !text-[0.62rem] !leading-normal">
                        {{ t('brand.tagline') }}
                    </p>
                </div>
            </Link>

            <div
                class="vx-card relative w-full min-w-0 overflow-hidden border-vx-line/40 px-4 py-6 shadow-[0_24px_60px_-40px_rgb(var(--vx-accent)/0.3)] sm:rounded-xl sm:px-10 sm:py-10"
            >
                <slot />
            </div>
        </div>
    </div>
</template>
