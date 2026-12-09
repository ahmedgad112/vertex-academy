<script setup>
import MarketingLayout from '@/Layouts/MarketingLayout.vue';
import { vReveal } from '@/Composables/reveal';
import { useLang } from '@/Composables/useLang';
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    canLogin: Boolean,
    canRegister: Boolean,
    site: { type: Object, required: true },
});

const { t } = useLang();

const person = computed(() => props.site.person);
const x = computed(() => props.site.texts);

const groupLabel = computed(() =>
    person.value.section === 'advisory_board' ? x.value['advisory.eyebrow'] : t('site.leadership.eyebrow'),
);

const paragraphs = computed(() =>
    String(person.value.body ?? '')
        .split(/\r?\n/)
        .map((line) => line.trim())
        .filter(Boolean),
);

const initials = (name) =>
    String(name ?? '')
        .replace(/^((prof\.?|dr\.?|أ\.د\.|د\.)\s*)+/gi, '')
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2)
        .map((word) => word[0])
        .join('')
        .toUpperCase();

/** YouTube / Vimeo links become an embedded player; anything else stays a plain link. */
const embedUrl = computed(() => {
    const url = person.value.video_url;
    if (!url) {
        return null;
    }

    const youtube = url.match(/(?:youtube\.com\/(?:watch\?v=|embed\/|shorts\/)|youtu\.be\/)([\w-]{11})/);
    if (youtube) {
        return `https://www.youtube-nocookie.com/embed/${youtube[1]}`;
    }

    const vimeo = url.match(/vimeo\.com\/(\d+)/);
    return vimeo ? `https://player.vimeo.com/video/${vimeo[1]}` : null;
});
</script>

<template>
    <Head :title="person.title" />

    <MarketingLayout :can-login="canLogin" :can-register="canRegister">
        <!-- Profile hero -->
        <section v-reveal class="relative overflow-hidden border-b border-vx-line/20 bg-vx-band">
            <div class="section-shell grid items-stretch gap-10 py-14 lg:grid-cols-5 lg:py-20">
                <div class="vx-slide-in relative min-h-[26rem] overflow-hidden rounded-xl bg-vx-elevated shadow-xl shadow-black/10 lg:col-span-2 lg:min-h-[32rem]">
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
                        class="absolute inset-0 h-full w-full object-cover object-bottom"
                    />
                    <span
                        v-else
                        class="absolute inset-0 flex items-center justify-center bg-gradient-to-br from-vx-primary/25 via-vx-elevated to-vx-accent/20 font-display text-8xl text-vx-accent"
                        aria-hidden="true"
                    >
                        {{ initials(person.title) }}
                    </span>
                </div>

                <div class="flex flex-col justify-center lg:col-span-3">
                    <Link :href="route('leadership')" class="vx-blur-in inline-flex w-fit items-center gap-2 text-sm font-semibold text-vx-muted transition hover:text-vx-accent">
                        <span aria-hidden="true" class="inline-block rtl:rotate-180">←</span>
                        {{ t('site.leadership.back') }}
                    </Link>

                    <p class="vx-blur-in mt-8 eyebrow">{{ groupLabel }}</p>

                    <div class="vx-wipe mt-5 -ms-5 sm:-ms-8">
                        <div class="vx-name-plate inline-block bg-vx-primary py-4 pe-16 ps-5 sm:ps-8">
                            <h1 class="vx-wipe vx-delay-1 font-display text-3xl font-semibold leading-tight text-vx-primary-ink sm:text-5xl">
                                {{ person.title }}
                            </h1>
                        </div>
                    </div>

                    <p v-if="person.subtitle" class="vx-wipe vx-delay-2 mt-6 text-lg font-semibold text-vx-accent sm:text-xl">
                        {{ person.subtitle }}
                    </p>

                    <div class="vx-blur-in vx-delay-3 mt-8 flex flex-wrap gap-3">
                        <a v-if="person.link_url" :href="person.link_url" target="_blank" rel="noopener" class="vx-btn vx-btn-primary">
                            {{ t('site.leadership.profile_link') }}
                            <span aria-hidden="true">↗</span>
                        </a>
                        <a v-if="person.video_url && !embedUrl" :href="person.video_url" target="_blank" rel="noopener" class="vx-btn vx-btn-outline">
                            <span aria-hidden="true">▶</span>
                            {{ x['leadership.watch_video'] }}
                        </a>
                    </div>
                </div>
            </div>
        </section>

        <!-- Biography + video -->
        <section class="py-16 sm:py-20">
            <div class="section-shell grid gap-12" :class="person.video_file_url || embedUrl ? 'lg:grid-cols-2' : ''">
                <div class="max-w-3xl">
                    <p class="eyebrow">{{ t('site.leadership.bio') }}</p>
                    <div v-if="paragraphs.length" class="mt-6 space-y-4 border-s-2 border-vx-primary/60 ps-5 text-base leading-relaxed text-vx-muted sm:text-lg" dir="auto">
                        <p v-for="(line, index) in paragraphs" :key="index">{{ line }}</p>
                    </div>
                    <p v-else class="mt-6 text-vx-muted">{{ t('site.leadership.no_bio') }}</p>
                </div>

                <div v-if="person.video_file_url || embedUrl">
                    <p class="eyebrow">{{ x['leadership.watch_video'] }}</p>
                    <video
                        v-if="person.video_file_url"
                        :src="person.video_file_url"
                        :poster="person.image_url || undefined"
                        controls
                        preload="metadata"
                        class="mt-6 aspect-video w-full rounded-xl bg-black shadow-lg"
                    />
                    <iframe
                        v-else
                        :src="embedUrl"
                        :title="person.title"
                        class="mt-6 aspect-video w-full rounded-xl bg-black shadow-lg"
                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                        allowfullscreen
                    />
                </div>
            </div>
        </section>

        <!-- Others in the same group -->
        <section v-if="site.others.length" class="border-t border-vx-line/20 bg-vx-band py-16 sm:py-20">
            <div class="section-shell">
                <h2 class="display-title">{{ t('site.leadership.others') }}</h2>

                <div class="mt-10 grid grid-cols-2 gap-5 sm:grid-cols-3 lg:grid-cols-4">
                    <Link
                        v-for="other in site.others"
                        :key="other.id"
                        :href="route('leadership.show', other.id)"
                        class="vx-card vx-card-hover group overflow-hidden"
                    >
                        <div class="relative aspect-[4/5] overflow-hidden bg-vx-elevated">
                            <img
                                v-if="other.image_url"
                                :src="other.image_url"
                                :alt="other.title"
                                loading="lazy"
                                class="h-full w-full object-cover object-bottom transition duration-500 group-hover:scale-105"
                            />
                            <span
                                v-else
                                class="absolute inset-0 flex items-center justify-center bg-gradient-to-br from-vx-primary/25 via-vx-elevated to-vx-accent/20 font-display text-5xl text-vx-accent"
                                aria-hidden="true"
                            >
                                {{ initials(other.title) }}
                            </span>
                        </div>
                        <div class="p-4">
                            <h3 class="font-display text-lg font-medium leading-snug text-vx-ink transition group-hover:text-vx-accent">{{ other.title }}</h3>
                            <p v-if="other.subtitle" class="mt-1 line-clamp-2 text-xs text-vx-muted">{{ other.subtitle }}</p>
                        </div>
                    </Link>
                </div>
            </div>
        </section>
    </MarketingLayout>
</template>
