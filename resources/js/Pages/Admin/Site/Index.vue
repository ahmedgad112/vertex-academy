<script setup>
import PortalLayout from '@/Layouts/PortalLayout.vue';
import { useAdminLinks } from '@/Composables/useAdminLinks';
import { useLang } from '@/Composables/useLang';
import { Head, Link, usePage } from '@inertiajs/vue3';

defineProps({
    sections: Array,
});

const page = usePage();
const { t } = useLang();
const { links } = useAdminLinks();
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
            </div>
        </template>

        <div class="space-y-5 px-4 py-8 sm:px-6 lg:px-8">
            <div
                v-if="page.props.flash?.success"
                class="rounded-xl border border-teal/30 bg-teal-mist px-4 py-3 text-sm text-teal-dark"
            >
                {{ page.props.flash.success }}
            </div>

            <!-- Settings cards -->
            <div class="grid gap-4 sm:grid-cols-2">
                <Link :href="route('admin.site.texts.edit')" class="vx-card vx-card-hover block p-6">
                    <p class="text-xs font-semibold uppercase tracking-[0.14em] text-gold-muted rtl:tracking-normal">
                        {{ t('admin.site.texts_label') }}
                    </p>
                    <h3 class="mt-2 font-display text-xl font-semibold text-navy">{{ t('admin.site.page_texts_title') }}</h3>
                    <p class="mt-2 text-sm leading-relaxed text-navy-muted">
                        {{ t('admin.site.page_texts_lead') }}
                    </p>
                </Link>

                <Link :href="route('admin.site.seating.edit')" class="vx-card vx-card-hover block p-6">
                    <p class="text-xs font-semibold uppercase tracking-[0.14em] text-gold-muted rtl:tracking-normal">
                        {{ t('admin.site.seating.label') }}
                    </p>
                    <h3 class="mt-2 font-display text-xl font-semibold text-navy">{{ t('admin.site.seating.title') }}</h3>
                    <p class="mt-2 text-sm leading-relaxed text-navy-muted">
                        {{ t('admin.site.seating.lead') }}
                    </p>
                </Link>
            </div>

            <!-- Content sections -->
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.14em] text-navy-muted">{{ t('admin.site.sections') }}</p>
                <div class="mt-3 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    <Link
                        v-for="section in sections"
                        :key="section.value"
                        :href="route('admin.site.items.index', section.value)"
                        class="vx-card vx-card-hover flex flex-col p-5"
                    >
                        <div class="flex items-start justify-between gap-3">
                            <h3 class="font-display text-lg font-semibold leading-snug text-navy">{{ section.label }}</h3>
                            <span class="shrink-0 rounded-full bg-navy/[0.06] px-2.5 py-1 font-mono text-xs font-semibold text-navy">
                                {{ section.count }}
                            </span>
                        </div>
                        <p class="mt-2 text-xs leading-relaxed text-navy-muted">{{ section.description }}</p>
                    </Link>
                </div>
            </div>
        </div>
    </PortalLayout>
</template>
