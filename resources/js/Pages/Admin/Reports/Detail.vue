<script setup>
import AppButton from '@/Components/AppButton.vue';
import PortalLayout from '@/Layouts/PortalLayout.vue';
import { useAdminLinks } from '@/Composables/useAdminLinks';
import { useLang } from '@/Composables/useLang';
import { Head } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    section: { type: String, required: true },
    titleKey: { type: String, required: true },
    columns: { type: Array, default: () => [] },
    rows: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
    meta: { type: Object, default: () => ({}) },
});

const { links } = useAdminLinks();
const { t } = useLang();

const backHref = computed(() => {
    const params = {};
    if (props.filters.from) { params.from = props.filters.from; }
    if (props.filters.to) { params.to = props.filters.to; }
    if (props.filters.batch_id) { params.batch_id = props.filters.batch_id; }
    if (props.filters.course_id) { params.course_id = props.filters.course_id; }

    return route('admin.reports.index', params);
});

const pageTitle = computed(() => `${t(props.titleKey)} · ${t('admin.reports.title')}`);
</script>

<template>
    <Head :title="pageTitle" />

    <PortalLayout portal="admin" :title="t('portal.admin')" :links="links">
        <template #header>
            <div class="min-w-0">
                <AppButton :href="backHref" variant="outline" size="sm">
                    {{ t('admin.reports.back') }}
                </AppButton>
                <div class="mt-3">
                    <p class="text-xs font-semibold uppercase tracking-[0.2em] text-gold-muted rtl:tracking-normal">
                        {{ t('portal.section.reports') }}
                    </p>
                    <h2 class="mt-1 font-display text-3xl font-semibold tracking-tight text-navy sm:text-4xl">
                        {{ t(titleKey) }}
                    </h2>
                </div>
            </div>
        </template>

        <div class="space-y-5 px-4 py-8 sm:px-6 lg:px-8">
            <section class="vx-card overflow-hidden">
                <div class="flex items-center justify-between border-b border-navy/8 px-5 py-4 sm:px-6">
                    <h3 class="font-display text-xl font-semibold text-navy">{{ t(titleKey) }}</h3>
                    <span class="rounded-full bg-navy/[0.06] px-2.5 py-1 text-xs font-semibold text-navy" dir="ltr">
                        {{ meta.count ?? rows.length }}
                    </span>
                </div>

                <div v-if="!rows.length" class="px-5 py-14 text-center text-sm text-navy-muted sm:px-6">
                    {{ t('admin.reports.detail.empty') }}
                </div>

                <div v-else class="overflow-x-auto">
                    <table class="min-w-full text-start text-sm">
                        <thead class="border-b border-navy/10 bg-ivory/90">
                            <tr>
                                <th
                                    v-for="col in columns"
                                    :key="col.key"
                                    class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted"
                                >
                                    {{ t(col.label_key) }}
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-navy/8">
                            <tr
                                v-for="(row, idx) in rows"
                                :key="row.id ?? idx"
                                class="transition hover:bg-teal-mist/30"
                            >
                                <td
                                    v-for="col in columns"
                                    :key="col.key"
                                    class="px-5 py-4 text-start text-navy"
                                >
                                    {{ row[col.key] ?? '—' }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </PortalLayout>
</template>
