<script setup>
import PortalLayout from '@/Layouts/PortalLayout.vue';
import { useLang } from '@/Composables/useLang';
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
</script>

<template>
    <Head :title="t('attendance.student.title')" />

    <PortalLayout portal="student" :title="t('portal.student')" :links="links">
        <template #header>
            <div>
                <p class="vx-mono-label">{{ t('attendance.student.eyebrow') }}</p>
                <h2 class="mt-1 font-display text-3xl font-semibold text-vx-ink">{{ t('attendance.student.title') }}</h2>
            </div>
        </template>

        <div class="space-y-8 px-4 py-8 sm:px-6 lg:px-8">
            <div v-if="!batch" class="vx-card p-6 text-sm text-vx-muted">
                {{ t('attendance.student.no_batch') }}
            </div>

            <template v-else>
                <div class="vx-card p-5">
                    <p class="vx-mono-label">{{ course?.title }}</p>
                    <h3 class="mt-2 font-display text-2xl font-semibold text-vx-ink">{{ batch.name }}</h3>
                    <p v-if="enrollment" class="mt-2 text-sm text-vx-muted">
                        {{ enrollment.status_label }} · {{ enrollment.progress_percent }}%
                    </p>
                </div>

                <div class="grid gap-4 md:grid-cols-4">
                    <div class="vx-card p-4">
                        <p class="vx-mono-label">{{ t('attendance.summary.progress') }}</p>
                        <p class="mt-2 font-display text-3xl text-vx-ink">{{ summary.progress_percent }}%</p>
                    </div>
                    <div class="vx-card p-4">
                        <p class="vx-mono-label">{{ t('attendance.summary.attended') }}</p>
                        <p class="mt-2 font-display text-3xl text-vx-ink">
                            {{ summary.attended }} / {{ summary.total_sessions }}
                        </p>
                    </div>
                    <div class="vx-card p-4">
                        <p class="vx-mono-label">{{ t('attendance.status.present') }}</p>
                        <p class="mt-2 font-display text-3xl text-vx-ink">{{ summary.present }}</p>
                    </div>
                    <div class="vx-card p-4">
                        <p class="vx-mono-label">{{ t('attendance.status.absent') }}</p>
                        <p class="mt-2 font-display text-3xl text-vx-ink">{{ summary.absent }}</p>
                    </div>
                </div>

                <section>
                    <h3 class="font-display text-2xl font-semibold text-vx-ink">{{ t('attendance.student.history') }}</h3>
                    <div v-if="records.length" class="mt-4 overflow-x-auto border border-vx-line/20 bg-vx-surface">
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
                    <p v-else class="vx-card mt-4 p-6 text-sm text-vx-muted">{{ t('attendance.student.empty') }}</p>
                </section>

                <Link v-if="course?.slug" :href="route('student.library')" class="vx-btn vx-btn-outline">
                    {{ t('portal.my_library') }}
                </Link>
            </template>
        </div>
    </PortalLayout>
</template>
