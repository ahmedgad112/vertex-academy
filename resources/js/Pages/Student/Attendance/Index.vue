<script setup>
import PortalLayout from '@/Layouts/PortalLayout.vue';
import ViewModeToggle from '@/Components/ViewModeToggle.vue';
import { useLang } from '@/Composables/useLang';
import { useListViewMode } from '@/Composables/useListViewMode';
import { useStudentLinks } from '@/Composables/usePortalLinks';
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    batch: Object,
    course: Object,
    summary: Object,
    enrollment: Object,
    records: Array,
});

const { t } = useLang();
const { links } = useStudentLinks();
const { viewMode } = useListViewMode('student.attendance');

const statusTone = (status) => {
    if (status === 'present') {
        return 'border-teal/30 bg-teal-mist text-teal-dark';
    }

    if (status === 'late') {
        return 'border-gold/40 bg-ivory text-gold-muted';
    }

    if (status === 'absent') {
        return 'border-rose-200 bg-rose-50 text-rose-700';
    }

    return 'border-vx-line/25 bg-vx-elevated/40 text-vx-muted';
};
</script>

<template>
    <Head :title="t('attendance.student.title')" />

    <PortalLayout portal="student" :title="t('portal.student')" :links="links">
        <template #header>
            <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div class="min-w-0">
                    <p class="vx-mono-label">{{ t('attendance.student.eyebrow') }}</p>
                    <h2 class="mt-1 font-display text-2xl font-semibold text-vx-ink sm:text-3xl">
                        {{ t('attendance.student.title') }}
                    </h2>
                </div>
                <div class="w-full sm:w-auto">
                    <ViewModeToggle v-if="batch && records.length" v-model="viewMode" />
                </div>
            </div>
        </template>

        <div class="mx-auto max-w-6xl space-y-6 px-3 py-6 sm:space-y-8 sm:px-6 sm:py-8 lg:px-8">
            <div v-if="!batch" class="vx-card p-5 text-center text-sm text-vx-muted sm:p-6">
                {{ t('attendance.student.no_batch') }}
            </div>

            <template v-else>
                <div class="vx-card p-4 text-center sm:p-5 sm:text-start">
                    <p class="vx-mono-label break-words">{{ course?.title }}</p>
                    <h3 class="mt-2 font-display text-xl font-semibold text-vx-ink sm:text-2xl">{{ batch.name }}</h3>
                    <p v-if="enrollment" class="mt-2 text-sm text-vx-muted">
                        {{ enrollment.status_label }} · {{ enrollment.progress_percent }}%
                    </p>
                </div>

                <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
                    <div class="vx-card p-3 text-center sm:p-4">
                        <p class="vx-mono-label">{{ t('attendance.summary.progress') }}</p>
                        <p class="mt-2 font-display text-2xl text-vx-ink sm:text-3xl">{{ summary.progress_percent }}%</p>
                    </div>
                    <div class="vx-card p-3 text-center sm:p-4">
                        <p class="vx-mono-label">{{ t('attendance.summary.attended') }}</p>
                        <p class="mt-2 font-display text-2xl text-vx-ink sm:text-3xl">
                            {{ summary.attended }} / {{ summary.total_sessions }}
                        </p>
                    </div>
                    <div class="vx-card p-3 text-center sm:p-4">
                        <p class="vx-mono-label">{{ t('attendance.status.present') }}</p>
                        <p class="mt-2 font-display text-2xl text-vx-ink sm:text-3xl">{{ summary.present }}</p>
                    </div>
                    <div class="vx-card p-3 text-center sm:p-4">
                        <p class="vx-mono-label">{{ t('attendance.status.absent') }}</p>
                        <p class="mt-2 font-display text-2xl text-vx-ink sm:text-3xl">{{ summary.absent }}</p>
                    </div>
                </div>

                <section>
                    <div class="flex flex-col gap-3 text-start">
                        <h3 class="font-display text-xl font-semibold text-vx-ink sm:text-2xl">
                            {{ t('attendance.student.history') }}
                        </h3>
                    </div>

                    <p v-if="!records.length" class="vx-card mt-4 p-6 text-center text-sm text-vx-muted">
                        {{ t('attendance.student.empty') }}
                    </p>

                    <div
                        v-else-if="viewMode === 'cards'"
                        class="mt-4 grid justify-items-stretch gap-3 sm:grid-cols-2 xl:grid-cols-3"
                    >
                        <article
                            v-for="record in records"
                            :key="record.id"
                            class="vx-card flex flex-col items-center p-5 text-center"
                        >
                            <p class="font-display text-lg font-semibold text-vx-ink">{{ record.session_date }}</p>
                            <p
                                class="mt-3 inline-flex rounded-sm border px-2.5 py-1 text-xs font-semibold uppercase tracking-[0.12em]"
                                :class="statusTone(record.status)"
                            >
                                {{ record.status_label }}
                            </p>
                        </article>
                    </div>

                    <div v-else class="mt-4 overflow-x-auto border border-vx-line/20 bg-vx-surface">
                        <table class="min-w-full divide-y divide-vx-line/15 text-start text-sm">
                            <thead class="bg-vx-elevated/40">
                                <tr>
                                    <th class="px-4 py-3 font-semibold text-vx-ink">{{ t('attendance.session_date') }}</th>
                                    <th class="px-4 py-3 font-semibold text-vx-ink">{{ t('attendance.status_label') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-vx-line/15">
                                <tr v-for="record in records" :key="record.id">
                                    <td class="px-4 py-3 text-vx-ink">{{ record.session_date }}</td>
                                    <td class="px-4 py-3 text-vx-ink">{{ record.status_label }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>

                <div class="flex justify-center sm:justify-start">
                    <Link v-if="course?.slug" :href="route('student.library')" class="vx-btn vx-btn-outline">
                        {{ t('portal.my_library') }}
                    </Link>
                </div>
            </template>
        </div>
    </PortalLayout>
</template>
