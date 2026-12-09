<script setup>
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import LanguageSwitcher from '@/Components/LanguageSwitcher.vue';
import ThemeToggle from '@/Components/ThemeToggle.vue';
import { photo } from '@/Composables/sitePhotos';
import { useLang } from '@/Composables/useLang';
import { Link } from '@inertiajs/vue3';

/**
 * Sign-in / enrol layout: a large photo on the left, the form on the right.
 * On phones the photo becomes a short band above the form.
 */
defineProps({
    wide: { type: Boolean, default: false },
});

const { t, direction } = useLang();
</script>

<template>
    <div class="min-h-screen bg-vx-bg lg:flex lg:rtl:flex-row-reverse" :dir="direction">
        <!-- Photo side (always on the left on large screens) -->
        <aside class="relative h-56 overflow-hidden sm:h-72 lg:sticky lg:top-0 lg:h-screen lg:w-[46%] xl:w-1/2">
            <img :src="photo('auth_side')" alt="" class="absolute inset-0 h-full w-full scale-105 object-cover motion-safe:animate-[vx-auth-zoom_18s_ease-out_forwards]" />
            <div class="absolute inset-0 bg-gradient-to-t from-[#06131f]/95 via-[#06131f]/55 to-[#06131f]/20" />

            <div class="relative flex h-full flex-col justify-between p-5 sm:p-8 lg:p-12">
                <Link :href="route('home')" class="flex items-center gap-3 text-white">
                    <span class="h-11 w-11 shrink-0 overflow-hidden rounded-full ring-2 ring-white/40 sm:h-12 sm:w-12">
                        <ApplicationLogo />
                    </span>
                    <span class="min-w-0">
                        <span class="block truncate font-display text-base font-semibold leading-tight sm:text-lg">{{ t('brand.full') }}</span>
                        <span class="block truncate text-[0.7rem] uppercase tracking-[0.16em] text-white/70 rtl:tracking-normal">{{ t('brand.tagline') }}</span>
                    </span>
                </Link>

                <div class="hidden max-w-lg text-white lg:block" dir="auto">
                    <p class="text-sm font-bold uppercase tracking-[0.18em] text-vx-accent rtl:tracking-normal">{{ t('auth.side.eyebrow') }}</p>
                    <h2 class="mt-3 font-display text-4xl font-semibold leading-tight xl:text-5xl">{{ t('auth.side.title') }}</h2>
                    <p class="mt-4 text-base leading-relaxed text-white/80">{{ t('auth.side.lead') }}</p>
                    <ul class="mt-8 space-y-3 text-sm text-white/85">
                        <li v-for="n in 3" :key="n" class="flex items-center gap-3">
                            <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-vx-accent/90 text-[#06131f]">
                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
                            </span>
                            {{ t(`auth.side.point_${n}`) }}
                        </li>
                    </ul>
                </div>
            </div>
        </aside>

        <!-- Form side -->
        <main class="relative flex flex-1 flex-col px-4 pb-12 pt-5 sm:px-8 lg:min-h-screen lg:px-12 xl:px-20">
            <div class="flex items-center justify-between gap-2">
                <Link :href="route('home')" class="inline-flex items-center gap-1.5 text-sm font-medium text-vx-muted transition hover:text-vx-ink">
                    <span aria-hidden="true" class="inline-block rtl:rotate-180">←</span>
                    {{ t('auth.side.back_home') }}
                </Link>
                <div class="flex items-center gap-2">
                    <ThemeToggle />
                    <LanguageSwitcher />
                </div>
            </div>

            <div class="flex flex-1 items-center justify-center py-8 lg:py-12">
                <div class="w-full min-w-0" :class="wide ? 'max-w-2xl' : 'max-w-md'">
                    <slot />
                </div>
            </div>
        </main>
    </div>
</template>
