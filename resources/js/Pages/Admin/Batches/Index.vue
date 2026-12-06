<script setup>
import AppButton from '@/Components/AppButton.vue';
import ViewModeToggle from '@/Components/ViewModeToggle.vue';
import PortalLayout from '@/Layouts/PortalLayout.vue';
import { useAdminLinks } from '@/Composables/useAdminLinks';
import { useListViewMode } from '@/Composables/useListViewMode';
import { useLang } from '@/Composables/useLang';
import { Head, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    batches: { type: Array, default: () => [] },
    courses: { type: Array, default: () => [] },
});

const page = usePage();
const { links } = useAdminLinks();
const { t } = useLang();
const { viewMode } = useListViewMode('admin.batches');

const search = ref('');
const courseId = ref('');

const filteredBatches = computed(() => {
    const needle = search.value.trim().toLowerCase();
    const selectedCourse = courseId.value ? Number(courseId.value) : null;

    return props.batches.filter((batch) => {
        if (selectedCourse !== null) {
            const ids = (batch.course_ids || []).map(Number);
            if (!ids.includes(selectedCourse)) {
                return false;
            }
        }

        if (!needle) {
            return true;
        }

        const haystack = [batch.name, batch.course, String(batch.number ?? '')]
            .filter(Boolean)
            .join(' ')
            .toLowerCase();

        return haystack.includes(needle);
    });
});

const clearFilters = () => {
    search.value = '';
    courseId.value = '';
};
</script>

<template>
    <Head :title="t('admin.batches.title')" />

    <PortalLayout portal="admin" :title="t('portal.admin')" :links="links">
        <template #header>
            <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div class="min-w-0">
                    <p class="text-xs font-semibold uppercase tracking-[0.2em] text-gold-muted rtl:tracking-normal">
                        {{ t('admin.batches.eyebrow') }}
                    </p>
                    <h2 class="mt-1 font-display text-3xl font-semibold tracking-tight text-navy sm:text-4xl">
                        {{ t('admin.batches.title') }}
                    </h2>
                    <p class="mt-2 max-w-2xl text-sm leading-relaxed text-navy-muted">
                        {{ t('admin.batches.lead') }}
                    </p>
                </div>
                <AppButton :href="route('admin.batches.create')" size="sm" class="shrink-0">
                    {{ t('admin.batches.create') }}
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
                        <span class="inline-flex items-center rounded-full bg-navy/[0.06] px-3 py-1 text-xs font-semibold text-navy">
                            {{ t('admin.batches.count', { count: filteredBatches.length }) }}
                        </span>
                        <ViewModeToggle v-model="viewMode" />
                    </div>

                    <div class="flex w-full flex-col gap-3 sm:flex-row sm:items-center lg:max-w-2xl">
                        <label class="block w-full sm:w-48">
                            <span class="sr-only">{{ t('admin.batches.filter.course') }}</span>
                            <select
                                v-model="courseId"
                                class="w-full rounded-xl border-navy/10 bg-ivory/70 py-2.5 text-sm text-navy shadow-sm transition focus:border-teal/40 focus:bg-white focus:ring-2 focus:ring-teal/20"
                            >
                                <option value="">{{ t('admin.batches.filter.course_all') }}</option>
                                <option v-for="course in courses" :key="course.id" :value="String(course.id)">
                                    {{ course.title }}
                                </option>
                            </select>
                        </label>

                        <label class="relative block w-full flex-1">
                            <span class="sr-only">{{ t('admin.batches.search_ph') }}</span>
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
                                :placeholder="t('admin.batches.search_ph')"
                                class="w-full rounded-xl border-navy/10 bg-ivory/70 py-2.5 pe-10 ps-10 text-sm text-navy placeholder:text-navy-muted/80 shadow-sm transition focus:border-teal/40 focus:bg-white focus:ring-2 focus:ring-teal/20"
                                :aria-label="t('admin.batches.search_ph')"
                            />
                            <button
                                v-if="search || courseId"
                                type="button"
                                class="absolute inset-y-0 end-0 flex items-center pe-3 text-navy-muted transition hover:text-navy"
                                :aria-label="t('admin.learners.search_clear')"
                                @click="clearFilters"
                            >
                                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                    <path d="M6 6l8 8M14 6l-8 8" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" />
                                </svg>
                            </button>
                        </label>
                    </div>
                </div>
            </div>

            <div
                v-if="!filteredBatches.length"
                class="vx-card px-6 py-14 text-center text-sm text-navy-muted"
            >
                {{ t('admin.batches.empty') }}
            </div>

            <div v-else-if="viewMode === 'cards'" class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                <article
                    v-for="batch in filteredBatches"
                    :key="batch.id"
                    class="vx-card vx-card-hover flex flex-col p-5 text-start"
                >
                    <div class="min-w-0">
                        <p class="truncate font-display text-lg font-semibold text-navy">{{ batch.name }}</p>
                        <p class="mt-1 text-sm text-navy-muted">{{ batch.course || '—' }}</p>
                        <p class="mt-2 text-xs font-semibold uppercase tracking-[0.12em] text-gold-muted">
                            {{ t('admin.batches.number_label', { number: batch.number }) }}
                        </p>
                    </div>

                    <dl class="mt-4 space-y-2.5 text-sm">
                        <div class="flex justify-between gap-3 text-start">
                            <dt class="text-navy-muted">{{ t('admin.batches.learners') }}</dt>
                            <dd class="text-navy"><span dir="ltr">{{ batch.students }}</span></dd>
                        </div>
                        <div class="flex justify-between gap-3 text-start">
                            <dt class="text-navy-muted">{{ t('admin.batches.certificates') }}</dt>
                            <dd class="text-navy"><span dir="ltr">{{ batch.certificates }}</span></dd>
                        </div>
                        <div class="flex justify-between gap-3 text-start">
                            <dt class="text-navy-muted">{{ t('admin.batches.created') }}</dt>
                            <dd class="text-navy"><span dir="ltr">{{ batch.created_at || '—' }}</span></dd>
                        </div>
                    </dl>

                    <div class="mt-auto flex flex-wrap gap-2 border-t border-navy/8 pt-4">
                        <AppButton :href="route('admin.batches.show', batch.id)" variant="soft" size="sm">
                            {{ t('admin.batches.open') }}
                        </AppButton>
                        <AppButton :href="route('admin.batches.edit', batch.id)" variant="soft" size="sm">
                            {{ t('admin.batches.edit') }}
                        </AppButton>
                        <AppButton :href="route('admin.batches.delete', batch.id)" variant="danger" size="sm">
                            {{ t('admin.batches.delete') }}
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
                                    {{ t('admin.batches.batch') }}
                                </th>
                                <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">
                                    {{ t('admin.batches.courses') }}
                                </th>
                                <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">
                                    {{ t('admin.batches.learners') }}
                                </th>
                                <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">
                                    {{ t('admin.batches.certificates') }}
                                </th>
                                <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">
                                    {{ t('admin.batches.created') }}
                                </th>
                                <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">
                                    {{ t('applicants.action') }}
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-navy/8">
                            <tr
                                v-for="batch in filteredBatches"
                                :key="batch.id"
                                class="transition hover:bg-teal-mist/30"
                            >
                                <td class="px-5 py-4 text-start">
                                    <p class="font-semibold text-navy">{{ batch.name }}</p>
                                    <p class="mt-0.5 text-xs text-navy-muted">
                                        {{ t('admin.batches.number_label', { number: batch.number }) }}
                                    </p>
                                </td>
                                <td class="px-5 py-4 text-start text-navy-muted">{{ batch.course || '—' }}</td>
                                <td class="px-5 py-4 text-start text-navy-muted">
                                    <span dir="ltr">{{ batch.students }}</span>
                                </td>
                                <td class="px-5 py-4 text-start text-navy-muted">
                                    <span dir="ltr">{{ batch.certificates }}</span>
                                </td>
                                <td class="px-5 py-4 text-start text-navy-muted">
                                    <span dir="ltr">{{ batch.created_at || '—' }}</span>
                                </td>
                                <td class="px-5 py-4 text-start">
                                    <div class="flex flex-wrap gap-2">
                                        <AppButton :href="route('admin.batches.show', batch.id)" variant="soft" size="sm">
                                            {{ t('admin.batches.open') }}
                                        </AppButton>
                                        <AppButton :href="route('admin.batches.edit', batch.id)" variant="soft" size="sm">
                                            {{ t('admin.batches.edit') }}
                                        </AppButton>
                                        <AppButton :href="route('admin.batches.delete', batch.id)" variant="danger" size="sm">
                                            {{ t('admin.batches.delete') }}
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
