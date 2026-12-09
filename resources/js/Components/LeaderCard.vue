<script setup>
import { vReveal } from '@/Composables/reveal';
import { useLang } from '@/Composables/useLang';
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    person: { type: Object, required: true },
    label: { type: String, default: null },
    /** Put the photo before the text (alternating layouts). */
    mediaFirst: { type: Boolean, default: false },
    featured: { type: Boolean, default: false },
    /** Empty slot: same design, but no link, button or bio. */
    placeholder: { type: Boolean, default: false },
});

const { t } = useLang();

const href = computed(() => (props.placeholder ? null : route('leadership.show', props.person.id)));

const initials = computed(() =>
    String(props.person.title ?? '')
        .replace(/^((prof\.?|dr\.?|أ\.د\.|د\.)\s*)+/gi, '')
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2)
        .map((word) => word[0])
        .join('')
        .toUpperCase(),
);
</script>

<template>
    <article
        v-reveal
        class="vx-card group grid h-full overflow-hidden transition duration-300 hover:-translate-y-1 hover:shadow-2xl hover:shadow-black/20 sm:grid-cols-2"
    >
        <!-- Text -->
        <div
            class="relative flex flex-col justify-center px-6 py-10 sm:px-10"
            :class="[mediaFirst ? 'order-2' : 'order-2 sm:order-1', featured ? 'sm:min-h-[26rem]' : 'sm:min-h-[22rem]']"
        >
            <p v-if="label" class="vx-blur-in vx-mono-label mb-4">{{ label }}</p>

            <div class="vx-wipe -ms-6 mb-6 sm:-ms-10">
                <div class="vx-name-plate inline-block bg-vx-primary py-3 pe-12 ps-6 sm:ps-10">
                    <h2
                        class="vx-wipe vx-delay-1 font-display font-semibold leading-tight text-vx-primary-ink"
                        :class="featured ? 'text-2xl sm:text-3xl' : 'text-xl sm:text-2xl'"
                    >
                        {{ person.title }}
                    </h2>
                </div>
            </div>

            <p v-if="person.subtitle" class="vx-wipe vx-delay-2 text-sm font-semibold text-vx-accent">{{ person.subtitle }}</p>
            <p v-if="person.body" class="vx-wipe vx-delay-2 mt-3 line-clamp-3 text-sm leading-relaxed text-vx-muted" dir="auto">
                {{ person.body }}
            </p>

            <div v-if="!placeholder" class="vx-blur-in vx-delay-3 mt-8">
                <Link :href="href" class="group/btn relative inline-flex items-center rounded-full bg-vx-primary py-2.5 pe-6 ps-12 text-sm font-extrabold uppercase tracking-wide text-vx-primary-ink transition hover:scale-[1.04] rtl:tracking-normal">
                    <span class="absolute -start-3 top-1/2 flex h-11 w-11 -translate-y-1/2 items-center justify-center rounded-full bg-vx-surface text-vx-accent shadow-md ring-1 ring-vx-line/20">
                        <svg class="h-5 w-5 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 5l7 7-7 7M5 5l7 7-7 7" />
                        </svg>
                    </span>
                    {{ t('site.leadership.read_more') }}
                </Link>
            </div>
        </div>

        <!-- Photo / video -->
        <component
            :is="placeholder ? 'div' : Link"
            :href="href || undefined"
            :tabindex="placeholder ? undefined : -1"
            class="vx-slide-in relative block min-h-[22rem] overflow-hidden bg-vx-elevated"
            :class="[mediaFirst ? 'order-1' : 'order-1 sm:order-2', featured ? 'sm:min-h-[30rem]' : '']"
        >
            <video
                v-if="person.video_file_url"
                :src="person.video_file_url"
                :poster="person.image_url || undefined"
                class="absolute inset-0 h-full w-full object-cover"
                autoplay
                muted
                loop
                playsinline
                aria-hidden="true"
            />
            <img
                v-else-if="person.image_url"
                :src="person.image_url"
                :alt="person.title"
                loading="lazy"
                class="absolute inset-0 h-full w-full object-cover object-bottom transition duration-700 group-hover:scale-105"
            />
            <span
                v-else
                class="absolute inset-0 flex items-center justify-center bg-gradient-to-br from-vx-primary/25 via-vx-elevated to-vx-accent/20 font-display text-7xl text-vx-accent"
                aria-hidden="true"
            >
                <svg v-if="placeholder" class="h-28 w-28 opacity-70" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round" d="M15.75 7.5a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.5 20.1a7.5 7.5 0 0115 0" />
                </svg>
                <template v-else>{{ initials }}</template>
            </span>
        </component>
    </article>
</template>
