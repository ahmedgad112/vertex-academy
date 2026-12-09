<script setup>
import MarketingLayout from '@/Layouts/MarketingLayout.vue';
import PageBanner from '@/Components/PageBanner.vue';
import { useLang } from '@/Composables/useLang';
import { fallbackPhoto, photo } from '@/Composables/sitePhotos';
import { Head } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    canLogin: Boolean,
    canRegister: Boolean,
    site: { type: Object, required: true },
});

const { t } = useLang();

const x = computed(() => props.site.texts);
</script>

<template>
    <Head :title="x['programs.webinars_title']" />

    <MarketingLayout :can-login="canLogin" :can-register="canRegister">
        <PageBanner :image="photo('webinars_banner')">
            <div class="max-w-3xl">
                <p class="eyebrow">{{ x['programs.live'] }}</p>
                <h1 class="mt-4 font-display text-4xl font-medium tracking-tight text-vx-ink sm:text-6xl">
                    {{ x['programs.webinars_title'] }}
                </h1>
                <p class="mt-5 max-w-2xl body-copy">{{ t('site.webinars.lead') }}</p>
            </div>
        </PageBanner>

        <section class="py-16 sm:py-20">
            <div class="section-shell">
                <p v-if="!site.webinars.length" class="vx-card p-6 text-sm text-vx-muted">{{ x['programs.webinars_empty'] }}</p>

                <div v-else class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    <article
                        v-for="(webinar, index) in site.webinars"
                        :key="webinar.id"
                        class="vx-card vx-card-hover group flex flex-col overflow-hidden"
                    >
                        <div class="aspect-[16/10] overflow-hidden bg-vx-elevated">
                            <img
                                :src="webinar.image_url || fallbackPhoto(index)"
                                :alt="webinar.title"
                                loading="lazy"
                                class="h-full w-full object-cover transition duration-500 group-hover:scale-105"
                            />
                        </div>
                        <div class="flex flex-1 flex-col p-6">
                            <h2 class="font-display text-xl font-medium leading-snug text-vx-ink">{{ webinar.title }}</h2>
                            <p v-if="webinar.subtitle" class="mt-1 text-xs font-medium text-vx-accent">{{ webinar.subtitle }}</p>
                            <p v-if="webinar.body" class="mt-3 text-sm leading-relaxed text-vx-muted">{{ webinar.body }}</p>
                            <div v-if="webinar.link_url" class="mt-auto pt-5">
                                <a :href="webinar.link_url" target="_blank" rel="noopener" class="vx-btn vx-btn-sm vx-btn-primary">
                                    {{ t('schools.register') }}
                                </a>
                            </div>
                        </div>
                    </article>
                </div>
            </div>
        </section>
    </MarketingLayout>
</template>
