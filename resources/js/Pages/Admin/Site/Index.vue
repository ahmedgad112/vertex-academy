<script setup>
import PortalLayout from '@/Layouts/PortalLayout.vue';
import { useAdminLinks } from '@/Composables/useAdminLinks';
import { useLang } from '@/Composables/useLang';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    sections: Array,
});

const page = usePage();
const { t } = useLang();
const { links } = useAdminLinks();

/** Public pages in the order they appear in the website navigation. */
const PAGE_ORDER = ['news', 'about', 'leadership', 'webinars', 'faq'];

const pageGroups = computed(() =>
    PAGE_ORDER.map((pageKey) => ({
        key: pageKey,
        label: t(`admin.site.page.${pageKey}`),
        url: props.sections.find((section) => section.page === pageKey)?.page_url,
        sections: props.sections.filter((section) => section.page === pageKey && !section.retired),
    })).filter((group) => group.sections.length),
);

const archivedSections = computed(() => props.sections.filter((section) => section.retired));
const showArchived = ref(false);

const controlCards = computed(() => [
    {
        href: route('admin.schools.index'),
        label: t('admin.schools.label'),
        title: t('admin.schools.title'),
        lead: t('admin.schools.card_lead'),
        icon: 'M4.26 10.15A50.6 50.6 0 001.64 9.4c3-2.2 6.43-3.8 10.36-4.65 3.93.85 7.36 2.45 10.36 4.65-.89.26-1.76.5-2.62.75M4.26 10.15a50.7 50.7 0 0115.48 0M4.26 10.15v6.1M19.74 10.15v6.1M12 21v-5.6',
    },
    {
        href: route('admin.site.photos.edit'),
        label: t('admin.photos.label'),
        title: t('admin.photos.title'),
        lead: t('admin.photos.card_lead'),
        icon: 'M2.25 15.75l5.16-5.16a2.25 2.25 0 013.18 0l5.16 5.16m-1.5-1.5l1.41-1.41a2.25 2.25 0 013.18 0l2.91 2.91M3.75 21h16.5A1.5 1.5 0 0021.75 19.5V4.5A1.5 1.5 0 0020.25 3H3.75A1.5 1.5 0 002.25 4.5v15A1.5 1.5 0 003.75 21zM14.25 8.25h.01',
    },
    {
        href: route('admin.site.wording.edit'),
        label: t('admin.wording.label'),
        title: t('admin.wording.title'),
        lead: t('admin.wording.card_lead'),
        icon: 'M7.5 8.25h9m-9 3H12m-9.75 1.51c0 1.6 1.12 2.99 2.7 3.23 1.09.16 2.19.28 3.3.37V21l4.18-4.18a1.15 1.15 0 01.78-.33 48.3 48.3 0 005.83-.5c1.58-.23 2.7-1.62 2.7-3.23V6.74c0-1.6-1.12-2.99-2.7-3.23A48.4 48.4 0 0012 3c-2.39 0-4.74.17-7.04.51C3.38 3.75 2.25 5.14 2.25 6.74v6.02z',
    },
]);

const settingsCards = computed(() => [
    {
        href: route('admin.site.texts.edit'),
        label: t('admin.site.texts_label'),
        title: t('admin.site.page_texts_title'),
        lead: t('admin.site.page_texts_lead'),
        icon: 'M4 6h16M4 12h10M4 18h7',
    },
    {
        href: route('admin.site.seating.edit'),
        label: t('admin.site.seating.label'),
        title: t('admin.site.seating.title'),
        lead: t('admin.site.seating.lead'),
        icon: 'M7 20h10M9 16V8m6 8V8M5 8h14l-2-4H7L5 8z',
    },
]);
</script>

<template>
    <Head :title="`${t('portal.site')} · ${t('portal.admin')}`" />

    <PortalLayout portal="admin" :title="t('portal.admin')" :links="links">
        <template #header>
            <div class="min-w-0">
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-gold-muted rtl:tracking-normal">
                    {{ t('admin.site.eyebrow') }}
                </p>
                <h2 class="mt-1 font-display text-3xl font-semibold tracking-tight text-navy sm:text-4xl">
                    {{ t('portal.site') }}
                </h2>
                <p class="mt-2 max-w-2xl text-sm leading-relaxed text-navy-muted">{{ t('admin.site.items_lead') }}</p>
            </div>
        </template>

        <div class="space-y-8 px-4 py-8 sm:px-6 lg:px-8">
            <div
                v-if="page.props.flash?.success"
                class="rounded-xl border border-teal/30 bg-teal-mist px-4 py-3 text-sm text-teal-dark"
            >
                {{ page.props.flash.success }}
            </div>

            <!-- Main controls: schools, photos, wording -->
            <section class="grid gap-4 md:grid-cols-3">
                <Link v-for="card in controlCards" :key="card.href" :href="card.href" class="vx-card vx-card-hover group flex flex-col p-6">
                    <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-navy text-gold">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" :d="card.icon" />
                        </svg>
                    </span>
                    <p class="mt-4 text-xs font-semibold uppercase tracking-[0.14em] text-gold-muted rtl:tracking-normal">{{ card.label }}</p>
                    <h3 class="mt-1 font-display text-2xl font-semibold text-navy transition group-hover:text-teal-dark">{{ card.title }}</h3>
                    <p class="mt-2 flex-1 text-sm leading-relaxed text-navy-muted">{{ card.lead }}</p>
                    <span class="mt-4 text-sm font-semibold text-teal-dark">{{ t('admin.overview.flow_open') }}</span>
                </Link>
            </section>

            <!-- Content grouped by the public page that shows it -->
            <section v-for="group in pageGroups" :key="group.key">
                <div class="mb-3 flex items-center justify-between gap-3">
                    <h3 class="font-display text-xl font-semibold text-navy">{{ group.label }}</h3>
                    <a
                        v-if="group.url"
                        :href="group.url"
                        target="_blank"
                        rel="noopener"
                        class="inline-flex items-center gap-1 text-xs font-semibold text-teal-dark transition hover:text-navy"
                    >
                        {{ t('admin.site.view_on_site') }}
                        <span aria-hidden="true">↗</span>
                    </a>
                </div>

                <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    <Link
                        v-for="section in group.sections"
                        :key="section.value"
                        :href="route('admin.site.items.index', section.value)"
                        class="vx-card vx-card-hover group flex flex-col p-5"
                    >
                        <div class="flex items-start justify-between gap-3">
                            <h4 class="font-display text-lg font-semibold leading-snug text-navy transition group-hover:text-teal-dark">{{ section.label }}</h4>
                            <span class="shrink-0 rounded-full bg-navy/[0.06] px-2.5 py-1 font-mono text-xs font-semibold text-navy">
                                {{ section.count }}
                            </span>
                        </div>
                        <p class="mt-2 flex-1 text-xs leading-relaxed text-navy-muted">{{ section.description }}</p>

                        <div class="mt-4 flex items-center gap-3">
                            <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-navy/[0.07]">
                                <div
                                    class="h-full rounded-full bg-teal transition-all"
                                    :style="{ width: section.count ? `${(section.published / section.count) * 100}%` : '0%' }"
                                />
                            </div>
                            <span class="shrink-0 text-[0.7rem] font-semibold text-navy-muted">
                                {{ t('admin.site.visible_count', { published: section.published, total: section.count }) }}
                            </span>
                        </div>
                    </Link>
                </div>
            </section>

            <!-- Settings -->
            <section>
                <h3 class="mb-3 font-display text-xl font-semibold text-navy">{{ t('admin.site.settings') }}</h3>
                <div class="grid gap-4 sm:grid-cols-2">
                    <Link v-for="card in settingsCards" :key="card.href" :href="card.href" class="vx-card vx-card-hover flex gap-4 p-6">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-gold/15 text-gold-muted">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" :d="card.icon" />
                            </svg>
                        </span>
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-[0.14em] text-gold-muted rtl:tracking-normal">{{ card.label }}</p>
                            <h4 class="mt-1 font-display text-xl font-semibold text-navy">{{ card.title }}</h4>
                            <p class="mt-2 text-sm leading-relaxed text-navy-muted">{{ card.lead }}</p>
                        </div>
                    </Link>
                </div>
            </section>

            <!-- Archived -->
            <section v-if="archivedSections.length" class="vx-card overflow-hidden">
                <button
                    type="button"
                    class="flex w-full items-center justify-between gap-3 px-5 py-4 text-start sm:px-6"
                    :aria-expanded="showArchived"
                    @click="showArchived = !showArchived"
                >
                    <div>
                        <h3 class="font-display text-lg font-semibold text-navy">{{ t('admin.site.archived') }}</h3>
                        <p class="mt-1 text-xs text-navy-muted">{{ t('admin.site.archived_lead') }}</p>
                    </div>
                    <svg class="h-5 w-5 shrink-0 text-navy-muted transition" :class="showArchived ? 'rotate-180' : ''" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6" />
                    </svg>
                </button>
                <div v-if="showArchived" class="grid gap-2 border-t border-navy/8 p-4 sm:grid-cols-2 sm:p-5">
                    <Link
                        v-for="section in archivedSections"
                        :key="section.value"
                        :href="route('admin.site.items.index', section.value)"
                        class="flex items-center justify-between gap-3 rounded-lg px-3 py-2 text-sm text-navy-muted transition hover:bg-navy/[0.04] hover:text-navy"
                    >
                        {{ section.label }}
                        <span class="font-mono text-xs">{{ section.count }}</span>
                    </Link>
                </div>
            </section>
        </div>
    </PortalLayout>
</template>
