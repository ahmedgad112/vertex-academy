<script setup>
import AppButton from '@/Components/AppButton.vue';
import MarketingLayout from '@/Layouts/MarketingLayout.vue';
import PageBanner from '@/Components/PageBanner.vue';
import PublicCourseCard from '@/Components/PublicCourseCard.vue';
import { photo } from '@/Composables/sitePhotos';
import { useLang } from '@/Composables/useLang';
import { Head, router } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

const props = defineProps({
    courses: { type: Array, default: () => [] },
    schools: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
    types: { type: Array, default: () => [] },
    priceRange: { type: Object, default: () => ({ min: 0, max: 0 }) },
    canLogin: Boolean,
    canRegister: Boolean,
});

const { t } = useLang();

const search = ref(props.filters.q || '');
const minPrice = ref(props.filters.min_price ?? '');
const maxPrice = ref(props.filters.max_price ?? '');
const sortOptions = ['', 'price_asc', 'price_desc'];
const openSchool = ref(null);
const filterBarRef = ref(null);

/** On phones the filter panel is collapsed behind a toggle so the courses come first. */
const filtersOpen = ref(false);
const activeFilterCount = computed(
    () => ['school', 'type', 'q', 'min_price', 'max_price', 'sort'].filter((key) => props.filters[key] !== null && props.filters[key] !== undefined && props.filters[key] !== '').length,
);

const hasFilters = computed(() =>
    ['school', 'program', 'type', 'q', 'min_price', 'max_price', 'sort'].some((key) => props.filters[key] !== null && props.filters[key] !== undefined && props.filters[key] !== ''),
);

/**
 * Reload the listing with the given filters merged over the current ones.
 *
 * @param {Record<string, string|number|null>} changes
 */
const applyFilters = (changes) => {
    const next = { ...props.filters, ...changes };
    const query = Object.fromEntries(Object.entries(next).filter(([, value]) => value !== null && value !== undefined && value !== ''));

    openSchool.value = null;
    router.get(route('courses.index'), query, { preserveState: true, preserveScroll: true, replace: true });
};

const showAll = () => applyFilters({ school: null, program: null });
const pickSchool = (school) => applyFilters({ school: school.slug, program: null });
const pickProgram = (school, program) => applyFilters({ school: school.slug, program: program.id });
const pickType = (type) => applyFilters({ type: type || null });
const submitSearch = () => applyFilters({ q: search.value.trim() || null });
const submitPrice = () => applyFilters({ min_price: minPrice.value === '' ? null : minPrice.value, max_price: maxPrice.value === '' ? null : maxPrice.value });
const pickSort = (event) => applyFilters({ sort: event.target.value || null });
const clearFilters = () => {
    search.value = '';
    minPrice.value = '';
    maxPrice.value = '';
    openSchool.value = null;
    router.get(route('courses.index'), {}, { preserveState: true, preserveScroll: true, replace: true });
};

const toggleSchool = (slug) => {
    openSchool.value = openSchool.value === slug ? null : slug;
};

const onDocumentClick = (event) => {
    if (!filterBarRef.value?.contains(event.target)) {
        openSchool.value = null;
    }
};

const onDocumentKeydown = (event) => {
    if (event.key === 'Escape') {
        openSchool.value = null;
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
    <Head :title="t('home.courses.title')" />

    <MarketingLayout :can-login="canLogin" :can-register="canRegister">
        <PageBanner :image="photo('courses_banner')">
            <div class="max-w-2xl">
                <p class="eyebrow">{{ t('home.courses.eyebrow') }}</p>
                <h1 class="mt-4 display-title">{{ t('home.courses.title') }}</h1>
                <p class="mt-3 body-copy">{{ t('home.courses.lead') }}</p>

                <form class="relative mt-8 max-w-lg" role="search" @submit.prevent="submitSearch">
                    <input
                        v-model="search"
                        type="search"
                        class="vx-input pe-12"
                        :placeholder="t('courses.filter.search')"
                        :aria-label="t('courses.filter.search')"
                    />
                    <button
                        type="submit"
                        class="absolute inset-y-0 end-0 flex w-11 items-center justify-center text-vx-muted transition hover:text-vx-accent"
                        :aria-label="t('courses.filter.search')"
                    >
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 10.5a6.5 6.5 0 11-13 0 6.5 6.5 0 0113 0z" />
                        </svg>
                    </button>
                </form>
            </div>
        </PageBanner>

        <section class="py-12 sm:py-16">
            <div class="section-shell">
                <!-- Phone: filter toggle -->
                <div class="flex items-center justify-between gap-3 sm:hidden">
                    <button
                        type="button"
                        class="inline-flex items-center gap-2 rounded-lg bg-vx-surface px-4 py-2.5 text-sm font-semibold text-vx-ink shadow-sm ring-1 ring-vx-line/30"
                        :aria-expanded="filtersOpen"
                        aria-controls="course-filters"
                        @click="filtersOpen = !filtersOpen"
                    >
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 5h18M6 12h12M10 19h4" />
                        </svg>
                        {{ t('courses.filter.toggle') }}
                        <span v-if="activeFilterCount" class="rounded-full bg-vx-primary px-1.5 text-[0.65rem] text-vx-primary-ink">{{ activeFilterCount }}</span>
                        <svg class="h-4 w-4 transition" :class="filtersOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6" />
                        </svg>
                    </button>
                    <p class="text-sm font-semibold text-vx-ink">{{ t('courses.filter.showing', { count: courses.length }) }}</p>
                </div>

                <div id="course-filters" class="mt-5 sm:mt-0 sm:block" :class="filtersOpen ? 'block' : 'hidden'">
                <!-- School / specialty filters -->
                <div ref="filterBarRef" class="flex flex-wrap gap-2.5">
                    <button
                        type="button"
                        class="rounded-lg px-5 py-2.5 text-sm font-semibold shadow-sm transition"
                        :class="!filters.school ? 'bg-vx-primary text-vx-primary-ink' : 'bg-vx-surface text-vx-ink ring-1 ring-vx-line/30 hover:ring-vx-accent/60'"
                        @click="showAll"
                    >
                        {{ t('courses.filter.all') }}
                    </button>

                    <div v-for="school in schools" :key="school.slug" class="relative w-full sm:w-auto">
                        <button
                            type="button"
                            class="flex w-full items-center justify-between gap-2 rounded-lg px-4 py-2.5 text-start text-sm font-semibold shadow-sm transition sm:inline-flex sm:w-auto"
                            :class="filters.school === school.slug ? 'bg-vx-primary text-vx-primary-ink' : 'bg-vx-surface text-vx-ink ring-1 ring-vx-line/30 hover:ring-vx-accent/60'"
                            :aria-expanded="openSchool === school.slug"
                            aria-haspopup="menu"
                            @click.stop="toggleSchool(school.slug)"
                        >
                            <span class="flex-1">{{ school.title }}</span>
                            <span
                                class="rounded-full px-1.5 text-[0.65rem]"
                                :class="filters.school === school.slug ? 'bg-vx-primary-ink/15' : 'bg-vx-accent/15 text-vx-accent'"
                            >
                                {{ school.count }}
                            </span>
                            <svg
                                class="h-4 w-4 transition"
                                :class="openSchool === school.slug ? 'rotate-180' : ''"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2"
                                viewBox="0 0 24 24"
                                aria-hidden="true"
                            >
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6" />
                            </svg>
                        </button>

                        <div
                            v-if="openSchool === school.slug"
                            role="menu"
                            class="absolute start-0 top-[calc(100%+0.4rem)] z-30 min-w-[16rem] overflow-hidden rounded-lg border border-vx-line/25 bg-vx-surface py-1.5 shadow-lg shadow-black/10"
                        >
                            <button
                                type="button"
                                role="menuitem"
                                class="block w-full px-4 py-2 text-start text-sm font-semibold transition hover:bg-vx-elevated hover:text-vx-accent"
                                :class="filters.school === school.slug && !filters.program ? 'text-vx-accent' : 'text-vx-ink'"
                                @click="pickSchool(school)"
                            >
                                {{ t('courses.filter.all_in_school', { school: school.title }) }}
                            </button>
                            <button
                                v-for="program in school.programs"
                                :key="program.id"
                                type="button"
                                role="menuitem"
                                class="flex w-full items-center justify-between gap-4 px-4 py-2 text-start text-sm transition hover:bg-vx-elevated hover:text-vx-accent"
                                :class="filters.program === program.id ? 'font-semibold text-vx-accent' : 'text-vx-muted'"
                                @click="pickProgram(school, program)"
                            >
                                <span>{{ program.title }}</span>
                                <span class="text-xs">{{ program.count }}</span>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Type chips + result count -->
                <div class="mt-6 flex flex-wrap items-center justify-between gap-4 border-b border-vx-line/20 pb-5">
                    <div class="inline-flex flex-wrap gap-1.5 rounded-xl border border-vx-line/25 bg-vx-surface/80 p-1.5" role="group" :aria-label="t('courses.filter.type')">
                        <AppButton type="button" variant="chip" :active="!filters.type" @click="pickType(null)">
                            {{ t('home.courses.filter_all') }}
                        </AppButton>
                        <AppButton
                            v-for="type in types"
                            :key="type.value"
                            type="button"
                            variant="chip"
                            :active="filters.type === type.value"
                            @click="pickType(type.value)"
                        >
                            {{ type.label }}
                        </AppButton>
                    </div>

                    <div class="flex items-center gap-4 text-sm">
                        <p class="hidden font-semibold text-vx-ink sm:block">{{ t('courses.filter.showing', { count: courses.length }) }}</p>
                        <button v-if="hasFilters" type="button" class="font-semibold text-vx-accent transition hover:text-vx-accent-hover" @click="clearFilters">
                            {{ t('courses.filter.clear') }}
                        </button>
                    </div>
                </div>

                <!-- Price range + sort -->
                <div class="mt-5 flex flex-wrap items-end justify-between gap-4">
                    <form class="flex flex-wrap items-end gap-2" @submit.prevent="submitPrice">
                        <div>
                            <label for="min_price" class="mb-1 block text-xs font-semibold text-vx-ink">
                                {{ t('courses.filter.price') }} · {{ t('courses.filter.min_price') }}
                            </label>
                            <input id="min_price" v-model="minPrice" type="number" min="0" step="any" inputmode="decimal" class="vx-input w-32" :placeholder="String(priceRange.min)" />
                        </div>
                        <div>
                            <label for="max_price" class="mb-1 block text-xs font-semibold text-vx-ink">{{ t('courses.filter.max_price') }}</label>
                            <input id="max_price" v-model="maxPrice" type="number" min="0" step="any" inputmode="decimal" class="vx-input w-32" :placeholder="String(priceRange.max)" />
                        </div>
                        <button type="submit" class="vx-btn vx-btn-outline">{{ t('courses.filter.apply') }}</button>
                        <p v-if="priceRange.max > 0" class="w-full text-xs text-vx-muted">
                            {{ t('courses.filter.price_hint', { min: priceRange.min, max: priceRange.max }) }}
                        </p>
                    </form>

                    <div>
                        <label for="sort" class="mb-1 block text-xs font-semibold text-vx-ink">{{ t('courses.filter.sort') }}</label>
                        <select id="sort" class="vx-input w-52" :value="filters.sort || ''" @change="pickSort">
                            <option v-for="option in sortOptions" :key="option" :value="option">
                                {{ t(option ? `courses.filter.sort_${option}` : 'courses.filter.sort_newest') }}
                            </option>
                        </select>
                    </div>
                </div>

                </div>

                <p v-if="!courses.length" class="vx-card mt-8 p-6 text-sm text-vx-muted">{{ t('home.courses.empty') }}</p>

                <div v-else class="mt-8 grid gap-6 md:grid-cols-2 xl:grid-cols-3">
                    <PublicCourseCard v-for="(course, index) in courses" :key="course.id" :course="course" :index="index" />
                </div>
            </div>
        </section>
    </MarketingLayout>
</template>
