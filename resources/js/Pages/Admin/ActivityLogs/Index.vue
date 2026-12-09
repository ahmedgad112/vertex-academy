<script setup>
import SimplePagination from '@/Components/Admin/SimplePagination.vue';
import PortalLayout from '@/Layouts/PortalLayout.vue';
import { useAdminLinks } from '@/Composables/useAdminLinks';
import { useLang } from '@/Composables/useLang';
import { Head, router } from '@inertiajs/vue3';
import { computed, reactive, watch } from 'vue';

const props = defineProps({
    logs: { type: Object, default: () => ({ data: [], links: [] }) },
    filters: { type: Object, default: () => ({ search: '', group: '', action: '' }) },
    groups: { type: Array, default: () => [] },
    actions: { type: Array, default: () => [] },
});

const { t } = useLang();
const { links } = useAdminLinks();

const filters = reactive({ ...props.filters });

const groupActions = computed(() => props.actions.filter((action) => !filters.group || action.group === filters.group));

const groupClasses = {
    security: 'bg-rose-500/10 text-rose-700 dark:text-rose-300',
    users: 'bg-sky-500/10 text-sky-700 dark:text-sky-300',
    messages: 'bg-violet-500/10 text-violet-700 dark:text-violet-300',
    learning: 'bg-teal-mist text-teal-dark',
    certificates: 'bg-amber-500/10 text-amber-700 dark:text-amber-300',
    content: 'bg-navy/[0.06] text-navy',
};

let timer = null;
const apply = () =>
    router.get(
        route('admin.activity-logs.index'),
        {
            search: filters.search.trim() || undefined,
            group: filters.group || undefined,
            action: filters.action || undefined,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );

watch(
    () => filters.search,
    () => {
        clearTimeout(timer);
        timer = setTimeout(apply, 350);
    },
);
watch(
    () => filters.group,
    () => {
        filters.action = '';
        apply();
    },
);
watch(() => filters.action, apply);

const hasFilters = computed(() => filters.search || filters.group || filters.action);
const resetFilters = () => Object.assign(filters, { search: '', group: '', action: '' });

const detailText = (log) => {
    const details = log.details || {};
    const parts = [];
    if (details.fields?.length) {
        parts.push(`${t('admin.activity.detail.fields')}: ${details.fields.join(', ')}`);
    }
    if (details.login) {
        parts.push(`${t('admin.activity.detail.login')}: ${details.login}`);
    }
    if (details.recipients !== undefined) {
        parts.push(t('admin.activity.detail.recipients', { count: details.recipients }));
    }
    if (details.count !== undefined) {
        parts.push(t('admin.activity.detail.count', { count: details.count }));
    }

    return parts.join(' · ');
};
</script>

<template>
    <Head :title="`${t('admin.activity.title')} · ${t('portal.admin')}`" />

    <PortalLayout portal="admin" :title="t('portal.admin')" :links="links">
        <template #header>
            <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div class="min-w-0">
                    <p class="text-xs font-semibold uppercase tracking-[0.2em] text-gold-muted rtl:tracking-normal">
                        {{ t('portal.section.management') }}
                    </p>
                    <h2 class="mt-1 font-display text-3xl font-semibold tracking-tight text-navy sm:text-4xl">
                        {{ t('admin.activity.title') }}
                    </h2>
                    <p class="mt-2 max-w-2xl text-sm leading-relaxed text-navy-muted">{{ t('admin.activity.lead') }}</p>
                </div>
            </div>
        </template>

        <div class="space-y-5 px-4 py-8 sm:px-6 lg:px-8">
            <section class="vx-card space-y-3 p-4 sm:p-5">
                <div class="flex flex-wrap gap-2" role="radiogroup" :aria-label="t('admin.activity.filter_group')">
                    <button
                        v-for="group in ['', ...groups]"
                        :key="group || 'all'"
                        type="button"
                        role="radio"
                        :aria-checked="filters.group === group"
                        class="rounded-full border px-3.5 py-1.5 text-sm font-medium transition"
                        :class="filters.group === group ? 'border-teal bg-teal text-white' : 'border-navy/15 text-navy hover:border-teal/60'"
                        @click="filters.group = group"
                    >
                        {{ t(`admin.activity.group.${group || 'all'}`) }}
                    </button>
                </div>
                <div class="grid gap-2 sm:grid-cols-[1fr_minmax(0,18rem)_auto]">
                    <input v-model="filters.search" type="search" class="vx-input" :placeholder="t('admin.activity.search')" autocomplete="off" />
                    <select v-model="filters.action" class="vx-input" :aria-label="t('admin.activity.filter_action')">
                        <option value="">{{ t('admin.activity.any_action') }}</option>
                        <option v-for="action in groupActions" :key="action.value" :value="action.value">{{ action.label }}</option>
                    </select>
                    <button v-if="hasFilters" type="button" class="vx-btn vx-btn-ghost vx-btn-sm" @click="resetFilters">{{ t('admin.emails.reset_filters') }}</button>
                </div>
                <p class="text-xs text-navy-muted">{{ t('admin.activity.total', { count: logs.total ?? 0 }) }}</p>
            </section>

            <section class="vx-card overflow-hidden">
                <div v-if="!logs.data.length" class="px-6 py-14 text-center text-sm text-navy-muted">
                    {{ t('admin.activity.empty') }}
                </div>

                <div v-else class="overflow-x-auto">
                    <table class="min-w-full text-start text-sm">
                        <thead class="border-b border-navy/10 bg-ivory/90">
                            <tr>
                                <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">{{ t('admin.activity.col.action') }}</th>
                                <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">{{ t('admin.activity.col.actor') }}</th>
                                <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">{{ t('admin.activity.col.time') }}</th>
                                <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">{{ t('admin.activity.col.ip') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-navy/8">
                            <tr v-for="log in logs.data" :key="log.id" class="align-top transition hover:bg-teal-mist/30">
                                <td class="px-5 py-4 text-start">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold" :class="groupClasses[log.group]">{{ t(`admin.activity.group.${log.group}`) }}</span>
                                        <p class="font-semibold text-navy">{{ log.action_label }}</p>
                                    </div>
                                    <p v-if="log.target_label" class="mt-1 text-xs text-navy-muted">
                                        <span>{{ t('admin.activity.target') }}:</span>
                                        {{ log.target_label }}
                                        <span v-if="log.target_key" class="font-mono" dir="ltr">({{ log.target_key }})</span>
                                    </p>
                                    <p v-if="detailText(log)" class="mt-1 text-xs text-navy-muted" dir="auto">{{ detailText(log) }}</p>
                                </td>
                                <td class="px-5 py-4 text-start text-navy">{{ log.actor }}</td>
                                <td class="px-5 py-4 text-start">
                                    <time class="font-mono text-xs text-navy-muted" :datetime="log.created_at" dir="ltr">{{ log.created_at_human }}</time>
                                </td>
                                <td class="px-5 py-4 text-start font-mono text-xs text-navy-muted">
                                    <span dir="ltr">{{ log.ip_address }}</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <SimplePagination :paginator="logs" :label="t('admin.activity.pages')" />
        </div>
    </PortalLayout>
</template>
