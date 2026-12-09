<script setup>
import SimplePagination from '@/Components/Admin/SimplePagination.vue';
import PortalLayout from '@/Layouts/PortalLayout.vue';
import { useAdminLinks } from '@/Composables/useAdminLinks';
import { useLang } from '@/Composables/useLang';
import { Head, router } from '@inertiajs/vue3';
import { computed, reactive, watch } from 'vue';

const props = defineProps({
    logs: { type: Object, default: () => ({ data: [], links: [] }) },
    filters: { type: Object, default: () => ({ search: '', status: '', type: '' }) },
    types: { type: Array, default: () => [] },
    stats: { type: Object, default: () => ({}) },
});

const { t, locale } = useLang();
const { links } = useAdminLinks();
const filters = reactive({ ...props.filters });

const typeLabel = (type) => {
    const key = `admin.mail_log.type.${type}`;
    const label = t(key);

    return label === key ? type : label;
};

let timer = null;
const apply = () =>
    router.get(
        route('admin.mail-log.index'),
        { search: filters.search.trim() || undefined, status: filters.status || undefined, type: filters.type || undefined },
        { preserveState: true, preserveScroll: true, replace: true },
    );
watch(
    () => filters.search,
    () => {
        clearTimeout(timer);
        timer = setTimeout(apply, 350);
    },
);
watch(() => [filters.status, filters.type], apply);

const hasFilters = computed(() => filters.search || filters.status || filters.type);
const resetFilters = () => Object.assign(filters, { search: '', status: '', type: '' });

const formatDate = (value) =>
    value ? new Intl.DateTimeFormat(locale.value === 'ar' ? 'ar-EG' : 'en-GB', { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(value)) : '';
</script>

<template>
    <Head :title="`${t('admin.mail_log.title')} · ${t('portal.admin')}`" />

    <PortalLayout portal="admin" :title="t('portal.admin')" :links="links">
        <template #header>
            <div class="min-w-0">
                <h2 class="font-display text-3xl font-semibold tracking-tight text-navy sm:text-4xl">{{ t('admin.mail_log.title') }}</h2>
                <p class="mt-2 max-w-2xl text-sm leading-relaxed text-navy-muted">{{ t('admin.mail_log.lead') }}</p>
            </div>
        </template>

        <div class="space-y-5 px-4 py-8 sm:px-6 lg:px-8">
            <div class="grid gap-3 sm:grid-cols-3">
                <div class="vx-card p-4">
                    <p class="text-xs font-semibold uppercase tracking-wide text-navy-muted">{{ t('admin.mail_log.today') }}</p>
                    <p class="mt-1 font-display text-2xl font-semibold text-navy">{{ stats.today }}</p>
                </div>
                <div class="vx-card p-4">
                    <p class="text-xs font-semibold uppercase tracking-wide text-navy-muted">{{ t('admin.mail_log.total') }}</p>
                    <p class="mt-1 font-display text-2xl font-semibold text-navy">{{ stats.total }}</p>
                </div>
                <div class="vx-card p-4">
                    <p class="text-xs font-semibold uppercase tracking-wide text-navy-muted">{{ t('admin.mail_log.failed') }}</p>
                    <p class="mt-1 font-display text-2xl font-semibold" :class="stats.failed ? 'text-rose-600 dark:text-rose-300' : 'text-navy'">{{ stats.failed }}</p>
                </div>
            </div>

            <section class="vx-card grid gap-2 p-4 sm:grid-cols-[1fr_minmax(0,14rem)_minmax(0,12rem)_auto] sm:p-5">
                <input v-model="filters.search" type="search" class="vx-input" :placeholder="t('admin.mail_log.search')" autocomplete="off" />
                <select v-model="filters.type" class="vx-input" :aria-label="t('admin.mail_log.col.type')">
                    <option value="">{{ t('admin.mail_log.any_type') }}</option>
                    <option v-for="type in types" :key="type" :value="type">{{ typeLabel(type) }}</option>
                </select>
                <select v-model="filters.status" class="vx-input" :aria-label="t('admin.mail_log.col.status')">
                    <option value="">{{ t('admin.mail_log.any_status') }}</option>
                    <option value="sent">{{ t('admin.mail_log.status.sent') }}</option>
                    <option value="failed">{{ t('admin.mail_log.status.failed') }}</option>
                </select>
                <button v-if="hasFilters" type="button" class="vx-btn vx-btn-ghost vx-btn-sm" @click="resetFilters">{{ t('admin.emails.reset_filters') }}</button>
            </section>

            <section class="vx-card overflow-hidden">
                <p v-if="!logs.data.length" class="px-6 py-14 text-center text-sm text-navy-muted">{{ t('admin.mail_log.empty') }}</p>
                <div v-else class="overflow-x-auto">
                    <table class="min-w-full text-start text-sm">
                        <thead class="border-b border-navy/10 bg-ivory/90">
                            <tr>
                                <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">{{ t('admin.mail_log.col.to') }}</th>
                                <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">{{ t('admin.mail_log.col.subject') }}</th>
                                <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">{{ t('admin.mail_log.col.type') }}</th>
                                <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">{{ t('admin.mail_log.col.status') }}</th>
                                <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">{{ t('admin.mail_log.col.time') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-navy/8">
                            <tr v-for="log in logs.data" :key="log.id" class="align-top transition hover:bg-teal-mist/30">
                                <td class="px-5 py-3.5">
                                    <p v-if="log.to_name" class="font-medium text-navy">{{ log.to_name }}</p>
                                    <p class="text-xs text-navy-muted" dir="ltr">{{ log.to_email }}</p>
                                </td>
                                <td class="max-w-xs px-5 py-3.5 text-navy" dir="auto">{{ log.subject }}</td>
                                <td class="px-5 py-3.5">
                                    <span class="rounded-full bg-navy/[0.05] px-2.5 py-0.5 text-xs text-navy">{{ typeLabel(log.type) }}</span>
                                </td>
                                <td class="px-5 py-3.5">
                                    <span
                                        class="rounded-full px-2.5 py-0.5 text-xs font-semibold"
                                        :class="{
                                            'bg-teal-mist text-teal-dark': log.status === 'sent',
                                            'bg-rose-500/10 text-rose-600 dark:text-rose-300': log.status === 'failed',
                                            'bg-amber-500/10 text-amber-700 dark:text-amber-300': log.status === 'sending',
                                        }"
                                        >{{ t(`admin.mail_log.status.${log.status}`) }}</span
                                    >
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-xs text-navy-muted">{{ formatDate(log.created_at) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <SimplePagination :paginator="logs" :label="t('admin.activity.pages')" />
        </div>
    </PortalLayout>
</template>
