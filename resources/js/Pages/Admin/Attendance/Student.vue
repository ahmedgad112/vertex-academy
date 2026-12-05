<script setup>
import PortalLayout from '@/Layouts/PortalLayout.vue';
import ViewModeToggle from '@/Components/ViewModeToggle.vue';
import { useAdminLinks } from '@/Composables/useAdminLinks';
import { useListViewMode } from '@/Composables/useListViewMode';
import { useLang } from '@/Composables/useLang';
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    courses: { type: Array, default: () => [] },
    batch: Object,
    student: Object,
    summary: Object,
    records: Array,
});

const { links } = useAdminLinks();
const { t } = useLang();
const { viewMode } = useListViewMode('admin.batches.attendance.student');

const coursesLabel = computed(() =>
    (props.courses || []).map((course) => course.title).filter(Boolean).join(' · ') || '—',
);

const initials = computed(() => {
    const parts = String(props.student?.name || '')
        .trim()
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2);

    if (!parts.length) {
        return '?';
    }

    return parts.map((part) => part.charAt(0).toUpperCase()).join('');
});

const attendedDates = computed(() =>
    (props.records || []).filter((record) => record.status === 'present' || record.status === 'late'),
);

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

    return 'border-navy/15 bg-ivory text-navy-muted';
};
</script>

<template>
    <Head :title="`${student.name} · ${t('attendance.admin.title')}`" />

    <PortalLayout portal="admin" :title="t('portal.admin')" :links="links">
        <template #header>
            <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <Link
                        :href="route('admin.batches.attendance', batch.id)"
                        class="text-xs font-semibold uppercase tracking-[0.2em] text-gold-muted rtl:tracking-normal"
                    >
                        ← {{ t('attendance.admin.title') }}
                    </Link>
                    <h2 class="mt-1 font-display text-3xl font-semibold text-navy">
                        {{ t('attendance.admin.student_profile') }}
                    </h2>
                    <p class="mt-1 text-sm text-navy-muted">
                        {{ coursesLabel }} · {{ batch.name }}
                    </p>
                </div>
                <ViewModeToggle v-model="viewMode" />
            </div>
        </template>

        <div class="space-y-6 px-4 py-8 sm:px-6 lg:px-8">
            <div class="flex items-center gap-4 border border-navy/10 bg-white p-5">
                <img
                    v-if="student.photo_url"
                    :src="student.photo_url"
                    :alt="student.name"
                    class="h-16 w-16 rounded-full object-cover"
                />
                <div
                    v-else
                    class="flex h-16 w-16 items-center justify-center rounded-full bg-navy/10 text-lg font-semibold text-navy"
                    aria-hidden="true"
                >
                    {{ initials }}
                </div>
                <div class="min-w-0">
                    <p class="font-display text-2xl font-semibold text-navy">{{ student.name }}</p>
                    <p class="text-sm text-navy-muted">{{ student.email }}</p>
                    <p v-if="student.affiliation || student.id_passport" class="mt-1 text-xs text-navy-muted">
                        <span v-if="student.affiliation">{{ student.affiliation }}</span>
                        <span v-if="student.affiliation && student.id_passport"> · </span>
                        <span v-if="student.id_passport">{{ student.id_passport }}</span>
                    </p>
                </div>
            </div>

            <div class="grid gap-4 md:grid-cols-4">
                <div class="border border-navy/10 bg-white p-4">
                    <p class="text-xs uppercase tracking-[0.14em] text-navy-muted">{{ t('attendance.summary.progress') }}</p>
                    <p class="mt-2 font-display text-3xl text-navy">{{ summary.progress_percent }}%</p>
                </div>
                <div class="border border-navy/10 bg-white p-4">
                    <p class="text-xs uppercase tracking-[0.14em] text-navy-muted">{{ t('attendance.summary.attended') }}</p>
                    <p class="mt-2 font-display text-3xl text-navy">
                        {{ summary.attended }} / {{ summary.total_sessions }}
                    </p>
                </div>
                <div class="border border-navy/10 bg-white p-4">
                    <p class="text-xs uppercase tracking-[0.14em] text-navy-muted">{{ t('attendance.status.present') }}</p>
                    <p class="mt-2 font-display text-3xl text-navy">{{ summary.present }}</p>
                </div>
                <div class="border border-navy/10 bg-white p-4">
                    <p class="text-xs uppercase tracking-[0.14em] text-navy-muted">{{ t('attendance.status.absent') }}</p>
                    <p class="mt-2 font-display text-3xl text-navy">{{ summary.absent }}</p>
                </div>
            </div>

            <section>
                <h3 class="font-display text-xl font-semibold text-navy">
                    {{ t('attendance.admin.attended_days') }}
                </h3>
                <p class="mt-1 text-sm text-navy-muted">{{ t('attendance.admin.attended_days_lead') }}</p>

                <div v-if="!attendedDates.length" class="mt-4 border border-navy/10 bg-white px-4 py-6 text-sm text-navy-muted">
                    {{ t('attendance.admin.no_attended_days') }}
                </div>

                <div v-else-if="viewMode === 'cards'" class="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                    <article
                        v-for="record in attendedDates"
                        :key="record.id"
                        class="border border-navy/10 bg-white p-4"
                    >
                        <p class="font-display text-lg font-semibold text-navy">{{ record.session_date }}</p>
                        <p
                            class="mt-3 inline-flex rounded-sm border px-2.5 py-1 text-xs font-semibold uppercase tracking-[0.12em]"
                            :class="statusTone(record.status)"
                        >
                            {{ record.status_label }}
                        </p>
                    </article>
                </div>

                <ul v-else class="mt-4 divide-y divide-navy/10 border border-navy/10 bg-white">
                    <li
                        v-for="record in attendedDates"
                        :key="record.id"
                        class="flex items-center justify-between gap-3 px-4 py-3 text-sm"
                    >
                        <span class="font-medium text-navy">{{ record.session_date }}</span>
                        <span class="text-navy-muted">{{ record.status_label }}</span>
                    </li>
                </ul>
            </section>

            <section>
                <h3 class="font-display text-xl font-semibold text-navy">
                    {{ t('attendance.student.history') }}
                </h3>

                <div v-if="!records.length" class="mt-4 border border-navy/10 bg-white px-4 py-6 text-sm text-navy-muted">
                    {{ t('attendance.student.empty') }}
                </div>

                <div v-else-if="viewMode === 'cards'" class="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                    <article
                        v-for="record in records"
                        :key="`history-${record.id}`"
                        class="border border-navy/10 bg-white p-4"
                    >
                        <p class="font-display text-lg font-semibold text-navy">{{ record.session_date }}</p>
                        <p
                            class="mt-3 inline-flex rounded-sm border px-2.5 py-1 text-xs font-semibold uppercase tracking-[0.12em]"
                            :class="statusTone(record.status)"
                        >
                            {{ record.status_label }}
                        </p>
                    </article>
                </div>

                <div v-else class="mt-4 overflow-x-auto border border-navy/10 bg-white">
                    <table class="min-w-full divide-y divide-navy/10 text-start text-sm">
                        <thead class="bg-ivory">
                            <tr>
                                <th class="px-4 py-3 font-semibold text-navy">{{ t('attendance.session_date') }}</th>
                                <th class="px-4 py-3 font-semibold text-navy">{{ t('attendance.status_label') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-navy/10">
                            <tr v-for="record in records" :key="record.id">
                                <td class="px-4 py-3 text-navy">{{ record.session_date }}</td>
                                <td class="px-4 py-3 text-navy">{{ record.status_label }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </PortalLayout>
</template>
