<script setup>
import { askConfirm } from '@/Composables/useConfirm';
import AppButton from '@/Components/AppButton.vue';
import ViewModeToggle from '@/Components/ViewModeToggle.vue';
import PortalLayout from '@/Layouts/PortalLayout.vue';
import { useAdminLinks } from '@/Composables/useAdminLinks';
import { useListViewMode } from '@/Composables/useListViewMode';
import { useLang } from '@/Composables/useLang';
import { Head, router, usePage } from '@inertiajs/vue3';
import { ref, watch } from 'vue';

const props = defineProps({
    learners: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
    can: { type: Object, default: () => ({}) },
});

const page = usePage();
const search = ref(props.filters.search || '');
const { links } = useAdminLinks();
const { t } = useLang();
const { viewMode } = useListViewMode('admin.learners');

const applyFilters = () => {
    router.get(
        route('admin.learners.index'),
        {
            search: search.value.trim() || undefined,
        },
        {
            preserveState: true,
            replace: true,
        },
    );
};

watch(search, (value, oldValue) => {
    if (value === oldValue) {
        return;
    }

    clearTimeout(window.__learnerSearchTimer);
    window.__learnerSearchTimer = setTimeout(() => applyFilters(), 350);
});

const clearSearch = () => {
    search.value = '';
};

const destroyLearner = async (learner) => {
    if (!await askConfirm(t('admin.learners.delete_confirm', { name: learner.name }))) {
        return;
    }

    router.delete(route('admin.learners.destroy', learner.id));
};

const loginAs = (learner) => {
    router.post(route('admin.users.impersonate', learner.id));
};

const initials = (name) => {
    const parts = String(name || '')
        .trim()
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2);

    if (!parts.length) {
        return '—';
    }

    return parts.map((part) => part.charAt(0).toUpperCase()).join('');
};
</script>

<template>
    <Head :title="t('admin.learners.head')" />

    <PortalLayout portal="admin" :title="t('portal.admin')" :links="links">
        <template #header>
            <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div class="min-w-0">
                    <p class="text-xs font-semibold uppercase tracking-[0.2em] text-gold-muted rtl:tracking-normal">
                        {{ t('portal.section.users') }}
                    </p>
                    <h2 class="mt-1 font-display text-3xl font-semibold tracking-tight text-navy sm:text-4xl">
                        {{ t('admin.learners.title') }}
                    </h2>
                    <p class="mt-2 max-w-2xl text-sm leading-relaxed text-navy-muted">{{ t('admin.learners.lead') }}</p>
                </div>
                <AppButton v-if="can.create" :href="route('admin.learners.create')" size="sm" class="shrink-0">
                    {{ t('admin.learners.add') }}
                </AppButton>
            </div>
        </template>

        <div class="space-y-5 px-4 py-8 sm:px-6 lg:px-8">
            <div
                v-if="page.props.flash?.success"
                class="rounded-xl border border-teal/30 bg-teal-mist px-4 py-3 text-sm text-teal-dark"
            >
                {{ page.props.flash.success }}
            </div>

            <div class="vx-card p-4 sm:p-5">
                <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                    <div class="flex flex-wrap items-center gap-3">
                        <span
                            class="inline-flex items-center rounded-full bg-navy/[0.06] px-3 py-1 text-xs font-semibold text-navy"
                        >
                            {{ t('admin.learners.count', { count: learners.total || learners.data?.length || 0 }) }}
                        </span>
                        <ViewModeToggle v-model="viewMode" />
                    </div>

                    <label class="relative block w-full lg:max-w-md">
                        <span class="sr-only">{{ t('admin.learners.search_ph') }}</span>
                        <span class="pointer-events-none absolute inset-y-0 start-0 flex items-center ps-3 text-navy-muted">
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                <path
                                    d="M8.5 3a5.5 5.5 0 1 1 0 11 5.5 5.5 0 0 1 0-11Z"
                                    stroke="currentColor"
                                    stroke-width="1.6"
                                />
                                <path
                                    d="M13.2 13.2 17 17"
                                    stroke="currentColor"
                                    stroke-width="1.6"
                                    stroke-linecap="round"
                                />
                            </svg>
                        </span>
                        <input
                            v-model="search"
                            type="search"
                            :placeholder="t('admin.learners.search_ph')"
                            class="w-full rounded-xl border-navy/10 bg-ivory/70 py-2.5 pe-10 ps-10 text-sm text-navy placeholder:text-navy-muted/80 shadow-sm transition focus:border-teal/40 focus:bg-white focus:ring-2 focus:ring-teal/20"
                            :aria-label="t('admin.learners.search_ph')"
                        />
                        <button
                            v-if="search"
                            type="button"
                            class="absolute inset-y-0 end-0 flex items-center pe-3 text-navy-muted transition hover:text-navy"
                            :aria-label="t('admin.learners.search_clear')"
                            @click="clearSearch"
                        >
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                <path d="M6 6l8 8M14 6l-8 8" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" />
                            </svg>
                        </button>
                    </label>
                </div>
            </div>

            <div
                v-if="!learners.data?.length"
                class="vx-card px-6 py-14 text-center text-sm text-navy-muted"
            >
                {{ t('admin.learners.empty') }}
            </div>

            <div v-else-if="viewMode === 'cards'" class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                <article
                    v-for="learner in learners.data"
                    :key="learner.id"
                    class="vx-card vx-card-hover flex flex-col p-5 text-start"
                >
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex min-w-0 items-start gap-3">
                            <div
                                class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-navy/[0.06] font-display text-sm font-semibold text-navy"
                                aria-hidden="true"
                            >
                                {{ initials(learner.name) }}
                            </div>
                            <div class="min-w-0 text-start">
                                <p class="truncate font-display text-lg font-semibold text-navy">{{ learner.name }}</p>
                                <p class="mt-0.5 truncate text-sm text-navy-muted">
                                    <span dir="ltr">{{ learner.email }}</span>
                                </p>
                            </div>
                        </div>
                        <span
                            class="shrink-0 rounded-full px-2.5 py-1 text-[0.65rem] font-semibold uppercase tracking-[0.12em]"
                            :class="learner.is_active ? 'bg-teal-mist text-teal-dark' : 'bg-red-50 text-red-700'"
                        >
                            {{ learner.is_active ? t('applicants.active') : t('applicants.inactive') }}
                        </span>
                    </div>

                    <div class="mt-4 rounded-lg bg-ivory/80 px-3 py-2.5">
                        <p class="text-[0.65rem] font-semibold uppercase tracking-[0.14em] text-navy-muted">
                            {{ t('admin.learners.col.academic_id') }}
                        </p>
                        <p class="mt-1 font-mono text-sm font-semibold text-navy">
                            <span dir="ltr">{{ learner.academic_id || '—' }}</span>
                        </p>
                    </div>

                    <dl class="mt-4 space-y-2.5 text-sm">
                        <div class="flex justify-between gap-3 text-start">
                            <dt class="text-navy-muted">{{ t('applicants.id_passport') }}</dt>
                            <dd class="font-mono text-navy"><span dir="ltr">{{ learner.id_passport || '—' }}</span></dd>
                        </div>
                        <div class="flex justify-between gap-3 text-start">
                            <dt class="text-navy-muted">{{ t('admin.learners.col.enrollments') }}</dt>
                            <dd class="text-navy"><span dir="ltr">{{ learner.enrollments_count || 0 }}</span></dd>
                        </div>
                        <div class="flex justify-between gap-3 text-start">
                            <dt class="text-navy-muted">{{ t('applicants.batch') }}</dt>
                            <dd class="text-navy">{{ learner.batch || '—' }}</dd>
                        </div>
                        <div class="flex justify-between gap-3 text-start">
                            <dt class="text-navy-muted">{{ t('applicants.joined') }}</dt>
                            <dd class="text-navy"><span dir="ltr">{{ learner.created_at || '—' }}</span></dd>
                        </div>
                    </dl>

                    <div class="mt-auto flex flex-wrap gap-2 border-t border-navy/8 pt-4">
                        <AppButton
                            v-if="can.impersonate && page.props.auth.user.id !== learner.id && learner.is_active"
                            variant="soft"
                            size="sm"
                            @click="loginAs(learner)"
                        >
                            {{ t('impersonation.login_as') }}
                        </AppButton>
                        <AppButton :href="learner.profile_url" variant="soft" size="sm">
                            {{ t('admin.learners.open_profile') }}
                        </AppButton>
                        <AppButton :href="route('admin.learners.edit', learner.id)" variant="soft" size="sm">
                            {{ t('admin.learners.edit') }}
                        </AppButton>
                        <AppButton
                            v-if="page.props.auth.user.id !== learner.id"
                            variant="danger"
                            size="sm"
                            @click="destroyLearner(learner)"
                        >
                            {{ t('admin.learners.delete') }}
                        </AppButton>
                    </div>
                </article>
            </div>

            <div v-else class="vx-card overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full text-start text-sm">
                        <thead class="border-b border-navy/10 bg-ivory/90">
                            <tr>
                                <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">
                                    {{ t('admin.learners.col.academic_id') }}
                                </th>
                                <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">
                                    {{ t('admin.learners.col.name') }}
                                </th>
                                <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">
                                    {{ t('applicants.id_passport') }}
                                </th>
                                <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">
                                    {{ t('admin.users.col.status') }}
                                </th>
                                <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">
                                    {{ t('admin.learners.col.enrollments') }}
                                </th>
                                <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">
                                    {{ t('applicants.joined') }}
                                </th>
                                <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">
                                    {{ t('applicants.action') }}
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-navy/8">
                            <tr
                                v-for="learner in learners.data"
                                :key="learner.id"
                                class="transition hover:bg-teal-mist/30"
                            >
                                <td class="px-5 py-4 text-start">
                                    <span
                                        class="inline-flex rounded-md bg-navy/[0.05] px-2 py-1 font-mono text-xs font-semibold text-navy"
                                        dir="ltr"
                                    >
                                        {{ learner.academic_id || '—' }}
                                    </span>
                                </td>
                                <td class="px-5 py-4 text-start">
                                    <div class="flex items-center gap-3">
                                        <div
                                            class="hidden h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-navy/[0.06] text-xs font-semibold text-navy sm:flex"
                                            aria-hidden="true"
                                        >
                                            {{ initials(learner.name) }}
                                        </div>
                                        <div class="min-w-0">
                                            <p class="font-medium text-navy">{{ learner.name }}</p>
                                            <p class="mt-0.5 text-xs text-navy-muted">
                                                <span dir="ltr">{{ learner.email }}</span>
                                            </p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-4 text-start font-mono text-navy">
                                    <span dir="ltr">{{ learner.id_passport || '—' }}</span>
                                </td>
                                <td class="px-5 py-4 text-start">
                                    <span
                                        class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold"
                                        :class="learner.is_active ? 'bg-teal-mist text-teal-dark' : 'bg-red-50 text-red-700'"
                                    >
                                        {{ learner.is_active ? t('applicants.active') : t('applicants.inactive') }}
                                    </span>
                                </td>
                                <td class="px-5 py-4 text-start text-navy-muted">
                                    <span dir="ltr">{{ learner.enrollments_count || 0 }}</span>
                                    <span v-if="learner.batch" class="ms-1 text-xs">({{ learner.batch }})</span>
                                </td>
                                <td class="px-5 py-4 text-start text-navy-muted">
                                    <span dir="ltr">{{ learner.created_at }}</span>
                                </td>
                                <td class="px-5 py-4 text-start">
                                    <div class="flex flex-wrap gap-2">
                                        <AppButton
                                            v-if="can.impersonate && page.props.auth.user.id !== learner.id && learner.is_active"
                                            variant="soft"
                                            size="sm"
                                            @click="loginAs(learner)"
                                        >
                                            {{ t('impersonation.login_as') }}
                                        </AppButton>
                                        <AppButton :href="learner.profile_url" variant="soft" size="sm">
                                            {{ t('admin.learners.open_profile') }}
                                        </AppButton>
                                        <AppButton :href="route('admin.learners.edit', learner.id)" variant="soft" size="sm">
                                            {{ t('admin.learners.edit') }}
                                        </AppButton>
                                        <AppButton
                                            v-if="page.props.auth.user.id !== learner.id"
                                            variant="danger"
                                            size="sm"
                                            @click="destroyLearner(learner)"
                                        >
                                            {{ t('admin.learners.delete') }}
                                        </AppButton>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </PortalLayout>
</template>
