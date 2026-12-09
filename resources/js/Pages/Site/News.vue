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
    <Head :title="x['news.label']" />

    <MarketingLayout :can-login="canLogin" :can-register="canRegister">
        <PageBanner :image="photo('news_banner')">
            <div class="max-w-3xl">
                <p class="eyebrow">{{ t('brand.full') }}</p>
                <h1 class="mt-4 font-display text-4xl font-medium tracking-tight text-vx-ink sm:text-6xl">
                    {{ x['news.label'] }}
                </h1>
                <p class="mt-5 max-w-2xl body-copy">{{ t('site.news.lead') }}</p>
            </div>
        </PageBanner>

        <section class="py-16 sm:py-20">
            <div class="section-shell">
                <p v-if="!site.news.length" class="vx-card p-6 text-sm text-vx-muted">{{ t('site.news.empty') }}</p>

                <div v-else class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    <component
                        :is="item.link_url ? 'a' : 'article'"
                        v-for="(item, index) in site.news"
                        :key="item.id"
                        :href="item.link_url || undefined"
                        :target="item.link_url ? '_blank' : undefined"
                        rel="noopener"
                        class="vx-card vx-card-hover group flex flex-col overflow-hidden"
                    >
                        <div class="aspect-[16/10] overflow-hidden bg-vx-elevated">
                            <img
                                :src="item.image_url || fallbackPhoto(index)"
                                :alt="item.title"
                                loading="lazy"
                                class="h-full w-full object-cover transition duration-500 group-hover:scale-105"
                            />
                        </div>
                        <div class="flex flex-1 flex-col p-6">
                            <p class="font-mono text-[0.68rem] text-vx-accent">N.{{ index + 1 }}</p>
                            <h2 class="mt-2 font-display text-xl font-medium leading-snug text-vx-ink" dir="auto">{{ item.title }}</h2>
                            <p v-if="item.subtitle" class="mt-1 text-xs font-medium text-vx-accent">{{ item.subtitle }}</p>
                            <p v-if="item.body" class="mt-3 text-sm leading-relaxed text-vx-muted">{{ item.body }}</p>
                            <span
                                v-if="item.link_url"
                                class="mt-auto pt-5 text-xs font-semibold uppercase tracking-[0.14em] text-vx-accent rtl:tracking-normal"
                            >
                                {{ t('site.read_more') }} →
                            </span>
                        </div>
                    </component>
                </div>
            </div>
        </section>
    </MarketingLayout>
</template>
