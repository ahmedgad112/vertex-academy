<script setup>
import MarketingLayout from '@/Layouts/MarketingLayout.vue';
import PageBanner from '@/Components/PageBanner.vue';
import { photo } from '@/Composables/sitePhotos';
import { useLang } from '@/Composables/useLang';
import { Head, Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    canLogin: Boolean,
    canRegister: Boolean,
    site: { type: Object, required: true },
});

const { t } = useLang();

const search = ref('');
const activeCategory = ref(null);
const openId = ref(props.site.groups[0]?.questions[0]?.id ?? null);

const categoryLabel = (group) => group.category || t('site.faq.general');

const hasCategories = computed(() => props.site.groups.length > 1);

const totalQuestions = computed(() => props.site.groups.reduce((sum, group) => sum + group.questions.length, 0));

/** Groups after the category chip and the search box are applied. */
const visibleGroups = computed(() => {
    const term = search.value.trim().toLowerCase();

    return props.site.groups
        .filter((group) => activeCategory.value === null || categoryLabel(group) === activeCategory.value)
        .map((group) => ({
            ...group,
            questions: term
                ? group.questions.filter((question) => `${question.title} ${question.body ?? ''}`.toLowerCase().includes(term))
                : group.questions,
        }))
        .filter((group) => group.questions.length);
});

const paragraphs = (text) =>
    String(text ?? '')
        .split(/\r?\n/)
        .map((line) => line.trim())
        .filter(Boolean);

const toggle = (id) => {
    openId.value = openId.value === id ? null : id;
};
</script>

<template>
    <Head :title="t('site.faq.title')" />

    <MarketingLayout :can-login="canLogin" :can-register="canRegister">
        <PageBanner :image="photo('faq_banner')">
            <div class="max-w-2xl">
                <p class="eyebrow">{{ t('site.faq.eyebrow') }}</p>
                <h1 class="mt-4 display-title">{{ t('site.faq.title') }}</h1>
                <p class="mt-3 body-copy">{{ t('site.faq.lead') }}</p>

                <div v-if="totalQuestions" class="relative mt-8 max-w-lg">
                    <input
                        v-model="search"
                        type="search"
                        class="vx-input pe-12"
                        :placeholder="t('site.faq.search')"
                        :aria-label="t('site.faq.search')"
                    />
                    <svg class="pointer-events-none absolute end-4 top-1/2 h-5 w-5 -translate-y-1/2 text-vx-muted" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 10.5a6.5 6.5 0 11-13 0 6.5 6.5 0 0113 0z" />
                    </svg>
                </div>
            </div>
        </PageBanner>

        <section class="py-14 sm:py-20">
            <div class="section-shell max-w-4xl">
                <p v-if="!totalQuestions" class="vx-card p-8 text-center text-vx-muted">{{ t('site.faq.empty') }}</p>

                <template v-else>
                    <!-- Category chips -->
                    <div v-if="hasCategories" class="mb-8 flex flex-wrap gap-2" role="group" :aria-label="t('site.faq.categories')">
                        <button
                            type="button"
                            class="rounded-full px-4 py-2 text-sm font-semibold transition"
                            :class="activeCategory === null ? 'bg-vx-primary text-vx-primary-ink' : 'bg-vx-surface text-vx-ink ring-1 ring-vx-line/30 hover:ring-vx-accent/60'"
                            @click="activeCategory = null"
                        >
                            {{ t('courses.filter.all') }}
                        </button>
                        <button
                            v-for="group in site.groups"
                            :key="categoryLabel(group)"
                            type="button"
                            class="rounded-full px-4 py-2 text-sm font-semibold transition"
                            :class="activeCategory === categoryLabel(group) ? 'bg-vx-primary text-vx-primary-ink' : 'bg-vx-surface text-vx-ink ring-1 ring-vx-line/30 hover:ring-vx-accent/60'"
                            @click="activeCategory = categoryLabel(group)"
                        >
                            {{ categoryLabel(group) }}
                            <span class="ms-1 opacity-70">{{ group.questions.length }}</span>
                        </button>
                    </div>

                    <p v-if="!visibleGroups.length" class="vx-card p-8 text-center text-vx-muted">{{ t('site.faq.no_results') }}</p>

                    <div class="space-y-10">
                        <div v-for="group in visibleGroups" :key="categoryLabel(group)">
                            <h2 v-if="hasCategories" class="mb-4 font-display text-2xl font-medium text-vx-ink">{{ categoryLabel(group) }}</h2>

                            <div class="space-y-3">
                                <article
                                    v-for="question in group.questions"
                                    :key="question.id"
                                    class="vx-card overflow-hidden transition"
                                    :class="openId === question.id ? 'ring-1 ring-vx-primary/60' : ''"
                                >
                                    <h3>
                                        <button
                                            type="button"
                                            class="flex w-full items-center justify-between gap-4 px-5 py-4 text-start sm:px-6 sm:py-5"
                                            :aria-expanded="openId === question.id"
                                            :aria-controls="`faq-answer-${question.id}`"
                                            @click="toggle(question.id)"
                                        >
                                            <span class="font-display text-lg font-medium leading-snug text-vx-ink sm:text-xl" dir="auto">{{ question.title }}</span>
                                            <span
                                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full transition duration-300"
                                                :class="openId === question.id ? 'rotate-45 bg-vx-primary text-vx-primary-ink' : 'bg-vx-elevated text-vx-accent'"
                                                aria-hidden="true"
                                            >
                                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" d="M12 5v14M5 12h14" />
                                                </svg>
                                            </span>
                                        </button>
                                    </h3>

                                    <!-- grid-rows 0fr → 1fr animates to the answer's natural height -->
                                    <div
                                        :id="`faq-answer-${question.id}`"
                                        class="grid transition-all duration-300 ease-out"
                                        :class="openId === question.id ? 'grid-rows-[1fr] opacity-100' : 'grid-rows-[0fr] opacity-0'"
                                    >
                                        <div class="overflow-hidden">
                                            <div class="space-y-3 border-t border-vx-line/20 px-5 pb-5 pt-4 text-base leading-relaxed text-vx-muted sm:px-6" dir="auto">
                                                <p v-for="(line, index) in paragraphs(question.body)" :key="index">{{ line }}</p>
                                            </div>
                                        </div>
                                    </div>
                                </article>
                            </div>
                        </div>
                    </div>
                </template>

                <!-- Still need help -->
                <div class="vx-card mt-14 flex flex-col items-start gap-4 p-6 sm:flex-row sm:items-center sm:justify-between sm:p-8">
                    <div>
                        <h2 class="font-display text-2xl font-medium text-vx-ink">{{ t('site.faq.still_title') }}</h2>
                        <p class="mt-1 text-sm text-vx-muted">{{ t('site.faq.still_lead') }}</p>
                    </div>
                    <Link :href="route('contact')" class="vx-btn vx-btn-primary shrink-0">{{ t('site.faq.contact') }}</Link>
                </div>
            </div>
        </section>
    </MarketingLayout>
</template>
