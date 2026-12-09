<script setup>
import MarketingLayout from '@/Layouts/MarketingLayout.vue';
import PageBanner from '@/Components/PageBanner.vue';
import { useLang } from '@/Composables/useLang';
import { photo } from '@/Composables/sitePhotos';
import { Head } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    canLogin: Boolean,
    canRegister: Boolean,
    site: { type: Object, required: true },
});

const { t } = useLang();

const x = computed(() => props.site.texts);

const waveHref = (wave) => wave.link_url || wave.video_url || wave.video_file_url || null;
</script>

<template>
    <Head :title="x['experience.title']" />

    <MarketingLayout :can-login="canLogin" :can-register="canRegister">
        <PageBanner :image="photo('experience_banner')">
            <div class="max-w-3xl">
                <p class="eyebrow">{{ x['experience.eyebrow'] }}</p>
                <h1 class="mt-4 font-display text-4xl font-medium tracking-tight text-vx-ink sm:text-6xl">
                    {{ x['experience.title'] }}
                </h1>
            </div>
        </PageBanner>

        <!-- Previous experiences -->
        <section id="programs" class="py-20 sm:py-24">
            <div class="section-shell">

                <div v-if="site.certifications.length">
                    <h3 class="vx-mono-label">{{ x['experience.certifications'] }}</h3>

                    <div class="mt-5 grid gap-5 lg:grid-cols-2">
                        <article
                            v-for="(program, index) in site.certifications"
                            :key="program.id"
                            class="vx-card flex flex-col overflow-hidden"
                        >
                            <div v-if="program.image_url" class="flex h-48 items-center justify-center vx-logo-tile p-4">
                                <img :src="program.image_url" :alt="program.title" class="h-full w-full object-contain" />
                            </div>
                            <div class="flex flex-1 flex-col p-6">
                                <p class="font-mono text-[0.68rem] text-vx-accent">A.{{ index + 1 }}</p>
                                <h4 class="mt-2 font-display text-xl font-medium leading-snug text-vx-ink">{{ program.title }}</h4>
                                <p v-if="program.subtitle" class="mt-2 text-xs font-medium text-vx-accent">{{ program.subtitle }}</p>
                                <p v-if="program.body" class="mt-3 text-sm leading-relaxed text-vx-muted">{{ program.body }}</p>

                                <video
                                    v-if="program.video_file_url"
                                    :src="program.video_file_url"
                                    controls
                                    preload="metadata"
                                    class="mt-5 w-full rounded-lg bg-black"
                                />
                                <a
                                    v-else-if="program.video_url"
                                    :href="program.video_url"
                                    target="_blank"
                                    rel="noopener"
                                    class="vx-btn vx-btn-sm vx-btn-outline mt-5"
                                >
                                    ▶ {{ x['leadership.watch_video'] }}
                                </a>

                                <div v-if="program.waves.length" class="mt-5 flex flex-wrap gap-2">
                                    <component
                                        :is="waveHref(wave) ? 'a' : 'span'"
                                        v-for="wave in program.waves"
                                        :key="wave.id"
                                        :href="waveHref(wave) || undefined"
                                        :target="waveHref(wave) ? '_blank' : undefined"
                                        rel="noopener"
                                        class="rounded-full border border-vx-line/40 px-3 py-1 text-xs font-medium text-vx-ink transition"
                                        :class="waveHref(wave) ? 'hover:border-vx-accent hover:text-vx-accent' : ''"
                                    >
                                        {{ wave.title }}
                                    </component>
                                </div>

                                <a
                                    v-if="program.link_url"
                                    :href="program.link_url"
                                    target="_blank"
                                    rel="noopener"
                                    class="mt-auto pt-6 text-xs font-semibold uppercase tracking-[0.14em] text-vx-accent rtl:tracking-normal"
                                >
                                    {{ x['experience.visit'] }} →
                                </a>
                            </div>
                        </article>
                    </div>
                </div>

                <div v-if="site.trainings.length" class="mt-14">
                    <h3 class="vx-mono-label">{{ x['experience.training'] }}</h3>

                    <div class="mt-5 grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
                        <article
                            v-for="(program, index) in site.trainings"
                            :key="program.id"
                            class="vx-card vx-card-hover flex flex-col overflow-hidden"
                        >
                            <div v-if="program.image_url" class="aspect-[4/3] vx-logo-tile">
                                <img :src="program.image_url" :alt="program.title" class="h-full w-full object-contain" />
                            </div>
                            <div class="flex flex-1 flex-col p-5">
                                <p class="font-mono text-[0.68rem] text-vx-accent">B.{{ index + 1 }}</p>
                                <h4 class="mt-2 font-display text-lg font-medium leading-snug text-vx-ink">{{ program.title }}</h4>
                                <p v-if="program.body" class="mt-2 text-xs leading-relaxed text-vx-muted">{{ program.body }}</p>
                                <a
                                    v-if="program.link_url"
                                    :href="program.link_url"
                                    target="_blank"
                                    rel="noopener"
                                    class="vx-btn vx-btn-sm vx-btn-primary mt-auto"
                                >
                                    {{ x['experience.reserve'] }}
                                </a>
                            </div>
                        </article>
                    </div>
                </div>
            </div>
        </section>
    </MarketingLayout>
</template>
