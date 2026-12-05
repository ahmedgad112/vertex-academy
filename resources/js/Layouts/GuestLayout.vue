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
        class="vx-grid-bg relative flex min-h-screen flex-col items-center overflow-x-hidden bg-vx-bg pt-8 sm:justify-center sm:pt-0"
        :dir="direction"
    >
        <div
            class="pointer-events-none absolute inset-0"
            style="background: radial-gradient(ellipse 60% 45% at 50% 0%, rgb(var(--vx-accent) / 0.14), transparent 60%);"
        />

        <div class="absolute end-4 top-4 z-10 flex items-center gap-2 sm:end-8 sm:top-8">
            <ThemeToggle />
            <LanguageSwitcher />
        </div>

        <div class="relative">
            <Link :href="route('home')" class="flex flex-col items-center gap-3">
                <span class="h-20 w-20 overflow-hidden rounded-full ring-2 ring-vx-accent/60 ring-offset-4 ring-offset-vx-bg">
                    <ApplicationLogo />
                </span>
                <div class="text-center">
                    <p class="font-display text-2xl font-medium text-vx-ink">{{ t('brand.full') }}</p>
                    <p class="vx-mono-label mt-1 !text-[0.62rem]">{{ t('brand.tagline') }}</p>
                </div>
            </Link>
        </div>

        <div
            class="vx-card relative mt-8 w-full overflow-hidden border-vx-line/40 px-6 py-8 shadow-[0_24px_60px_-40px_rgb(var(--vx-accent)/0.3)] sm:max-w-lg sm:rounded-xl sm:px-10 sm:py-10"
        >
            <slot />
        </div>
    </div>
</template>
