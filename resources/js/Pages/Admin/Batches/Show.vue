<script setup>
import PortalLayout from '@/Layouts/PortalLayout.vue';
import ViewModeToggle from '@/Components/ViewModeToggle.vue';
import { useAdminLinks } from '@/Composables/useAdminLinks';
import { useListViewMode } from '@/Composables/useListViewMode';
import { useLang } from '@/Composables/useLang';
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    batch: { type: Object, required: true },
    courses: { type: Array, default: () => [] },
});

const { links } = useAdminLinks();
const { t } = useLang();
const { viewMode } = useListViewMode('admin.batches.show');

const openIcon =
    'M2.5 10C4.8 6.4 7.3 4.5 10 4.5S15.2 6.4 17.5 10C15.2 13.6 12.7 15.5 10 15.5S4.8 13.6 2.5 10zM10 7.25A2.75 2.75 0 1010 12.75 2.75 2.75 0 0010 7.25z';

const iconButtonClass =
    'inline-flex h-9 w-9 items-center justify-center rounded-sm border border-navy/15 text-navy transition hover:border-navy/30 hover:bg-ivory focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-navy';
</script>

<template>
    <Head :title="batch.name" />

    <PortalLayout portal="admin" :title="t('portal.admin')" :links="links">
        <template #header>
            <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <Link
                        :href="route('admin.batches.index')"
                        class="text-xs font-semibold uppercase tracking-[0.2em] text-gold-muted rtl:tracking-normal"
                    >
                        ← {{ t('admin.batches.title') }}
                    </Link>
                    <h2 class="mt-1 font-display text-3xl font-semibold text-navy">{{ batch.name }}</h2>
                    <p class="mt-1 text-sm text-navy-muted">
                        {{ t('admin.batches.number_label', { number: batch.number }) }}
                        · {{ t('attendance.students_count', { count: batch.students }) }}
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <ViewModeToggle v-model="viewMode" />
                    <Link :href="route('admin.batches.edit', batch.id)" class="vx-btn vx-btn-sm vx-btn-soft">
                        {{ t('admin.batches.edit') }}
                    </Link>
                </div>
            </div>
        </template>

        <div class="space-y-6 px-4 py-8 sm:px-6 lg:px-8">
            <section>
                <h3 class="font-display text-xl font-semibold text-navy">{{ t('admin.batches.courses') }}</h3>
                <p class="mt-1 text-sm text-navy-muted">{{ t('admin.batches.show.courses_lead') }}</p>

                <div v-if="!courses.length" class="mt-4 border border-navy/10 bg-white px-4 py-6 text-sm text-navy-muted">
                    {{ t('admin.batches.show.courses_empty') }}
                </div>

                <div v-else-if="viewMode === 'cards'" class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    <article
                        v-for="course in courses"
                        :key="course.id"
                        class="border border-navy/10 bg-white p-5"
                    >
                        <p class="font-display text-lg font-semibold text-navy">{{ course.title }}</p>
                        <p class="mt-1 text-xs uppercase tracking-[0.12em] text-navy-muted">{{ course.status }}</p>
                        <div class="mt-4">
                            <Link
                                :href="route('admin.batches.attendance', batch.id)"
                                class="vx-btn vx-btn-sm vx-btn-soft"
                                :title="t('attendance.admin.title')"
                            >
                                {{ t('attendance.admin.title') }}
                            </Link>
                        </div>
                    </article>
                </div>

                <div v-else class="mt-4 overflow-x-auto border border-navy/10 bg-white">
                    <table class="min-w-full text-sm">
                        <thead class="bg-ivory text-xs uppercase tracking-[0.14em] text-navy-muted">
                            <tr>
                                <th class="px-4 py-3 text-start">{{ t('admin.batches.course') }}</th>
                                <th class="px-4 py-3 text-start">{{ t('applicants.action') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-navy/10">
                            <tr v-for="course in courses" :key="course.id">
                                <td class="px-4 py-3">
                                    <p class="font-semibold text-navy">{{ course.title }}</p>
                                    <p class="text-xs text-navy-muted">{{ course.status }}</p>
                                </td>
                                <td class="px-4 py-3">
                                    <Link
                                        :href="route('admin.batches.attendance', batch.id)"
                                        :class="iconButtonClass"
                                        :title="t('attendance.admin.title')"
                                        :aria-label="t('attendance.admin.title')"
                                    >
                                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                            <path fill-rule="evenodd" clip-rule="evenodd" :d="openIcon" />
                                        </svg>
                                    </Link>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </PortalLayout>
</template>
