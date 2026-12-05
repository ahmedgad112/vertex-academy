<script setup>
import MarketingLayout from '@/Layouts/MarketingLayout.vue';
import { useLang } from '@/Composables/useLang';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    courses: Array,
    grouped: Object,
    filters: Object,
    types: Array,
    canLogin: Boolean,
    canRegister: Boolean,
});

const { t } = useLang();

const sections = computed(() => {
    if (props.filters.type) {
        return [
            {
                key: props.filters.type,
                label: props.types.find((type) => type.value === props.filters.type)?.label || props.filters.type,
                items: props.courses,
            },
        ];
    }

    return [
        { key: 'free', label: t('course.type.free'), items: props.grouped.free || [] },
        { key: 'short', label: t('course.type.short'), items: props.grouped.short || [] },
        { key: 'paid', label: t('course.type.paid'), items: props.grouped.paid || [] },
    ].filter((section) => section.items.length);
});

const filterType = (type) => {
    router.get(route('courses.index'), { type: type || undefined }, { preserveState: true, replace: true });
};
</script>

<template>
    <Head :title="t('home.courses.title')" />

    <MarketingLayout :can-login="canLogin" :can-register="canRegister">
        <section class="vx-grid-bg border-b border-vx-line/20 py-16 sm:py-20">
            <div class="section-shell">
                <p class="eyebrow">{{ t('home.courses.eyebrow') }}</p>
                <h1 class="mt-4 max-w-3xl display-title">{{ t('home.courses.title') }}</h1>
                <p class="mt-3 max-w-2xl body-copy">{{ t('home.courses.lead') }}</p>

                <div
                    class="mt-8 inline-flex max-w-full flex-wrap gap-1.5 rounded-xl border border-vx-line/25 bg-vx-surface/80 p-1.5 shadow-[0_1px_0_rgb(var(--vx-line)/0.12)]"
                    role="group"
                    :aria-label="t('home.courses.filter_all')"
                >
                    <button
                        type="button"
                        class="vx-btn vx-btn-chip"
                        :class="{ 'vx-btn-chip-active': !filters.type }"
                        @click="filterType(null)"
                    >
                        {{ t('home.courses.filter_all') }}
                    </button>
                    <button
                        v-for="type in types"
                        :key="type.value"
                        type="button"
                        class="vx-btn vx-btn-chip"
                        :class="{ 'vx-btn-chip-active': filters.type === type.value }"
                        @click="filterType(type.value)"
                    >
                        {{ type.label }}
                    </button>
                </div>
            </div>
        </section>

        <section class="py-16 sm:py-20">
            <div class="section-shell space-y-14">
                <p v-if="!courses.length" class="vx-card p-6 text-sm text-vx-muted">{{ t('home.courses.empty') }}</p>

                <div v-for="section in sections" :key="section.key">
                    <h2 class="vx-mono-label">{{ section.label }}</h2>
                    <div class="mt-5 grid gap-5 md:grid-cols-2 xl:grid-cols-3">
                        <article
                            v-for="course in section.items"
                            :key="course.id"
                            class="vx-card vx-card-hover flex flex-col overflow-hidden"
                        >
                            <div v-if="course.image_url" class="aspect-[16/10] overflow-hidden bg-vx-elevated">
                                <img :src="course.image_url" :alt="course.title" class="h-full w-full object-cover" />
                            </div>
                            <div class="flex flex-1 flex-col p-6">
                                <div class="flex items-start justify-between gap-3">
                                    <span class="rounded-full border border-vx-line/40 px-2.5 py-0.5 text-[0.65rem] font-semibold uppercase tracking-[0.12em] text-vx-muted rtl:tracking-normal">
                                        {{ course.status_label }}
                                    </span>
                                    <span class="text-xs font-semibold text-vx-accent">{{ course.type_label }}</span>
                                </div>
                                <h3 class="mt-3 font-display text-xl font-medium leading-snug text-vx-ink">{{ course.title }}</h3>
                                <p class="mt-3 flex-1 text-sm leading-relaxed text-vx-muted">
                                    {{ course.summary || course.description }}
                                </p>
                                <div class="mt-5 flex items-center justify-between gap-3 border-t border-vx-line/20 pt-4">
                                    <p class="text-sm font-semibold text-vx-ink">{{ course.price_label }}</p>
                                    <Link
                                        :href="route('courses.show', course.slug)"
                                        class="text-xs font-semibold uppercase tracking-[0.14em] text-vx-accent rtl:tracking-normal"
                                    >
                                        {{ t('home.courses.view') }} →
                                    </Link>
                                </div>
                            </div>
                        </article>
                    </div>
                </div>
            </div>
        </section>
    </MarketingLayout>
</template>
