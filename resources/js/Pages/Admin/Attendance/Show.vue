<script setup>
import PortalLayout from '@/Layouts/PortalLayout.vue';
import { useAdminLinks } from '@/Composables/useAdminLinks';
import { useLang } from '@/Composables/useLang';
import { Head, Link, router } from '@inertiajs/vue3';

const props = defineProps({
    course: Object,
    batch: Object,
    session_date: String,
    sessions: Array,
    summary: Object,
    students: Array,
});

const { links } = useAdminLinks();
const { t } = useLang();

const loadSession = (date) => {
    router.get(
        route('admin.batches.attendance', props.batch.id),
        { session_date: date || undefined },
        { preserveState: false, replace: true },
    );
};
</script>

<template>
    <Head :title="t('attendance.admin.title')" />

    <PortalLayout portal="admin" title="Admin Portal" :links="links">
        <template #header>
            <div>
                <Link :href="route('admin.batches.index')" class="text-xs font-semibold uppercase tracking-[0.2em] text-gold-muted">
                    ← Batches
                </Link>
                <h2 class="mt-1 font-display text-3xl font-semibold text-navy">{{ t('attendance.admin.title') }}</h2>
                <p class="mt-1 text-sm text-navy-muted">{{ course?.title }} · {{ batch.name }}</p>
            </div>
        </template>

        <div class="space-y-6 px-4 py-8 sm:px-6 lg:px-8">
            <div class="grid gap-4 md:grid-cols-4">
                <div class="border border-navy/10 bg-white p-4">
                    <p class="text-xs uppercase tracking-[0.14em] text-navy-muted">{{ t('attendance.summary.sessions') }}</p>
                    <p class="mt-2 font-display text-3xl text-navy">{{ summary.sessions }}</p>
                </div>
                <div class="border border-navy/10 bg-white p-4">
                    <p class="text-xs uppercase tracking-[0.14em] text-navy-muted">{{ t('attendance.status.present') }}</p>
                    <p class="mt-2 font-display text-3xl text-navy">{{ summary.present }}</p>
                </div>
                <div class="border border-navy/10 bg-white p-4">
                    <p class="text-xs uppercase tracking-[0.14em] text-navy-muted">{{ t('attendance.status.late') }}</p>
                    <p class="mt-2 font-display text-3xl text-navy">{{ summary.late }}</p>
                </div>
                <div class="border border-navy/10 bg-white p-4">
                    <p class="text-xs uppercase tracking-[0.14em] text-navy-muted">{{ t('attendance.status.absent') }}</p>
                    <p class="mt-2 font-display text-3xl text-navy">{{ summary.absent }}</p>
                </div>
            </div>

            <div v-if="sessions.length" class="flex flex-wrap gap-2">
                <button
                    v-for="date in sessions"
                    :key="date"
                    type="button"
                    class="vx-btn vx-btn-sm"
                    :class="date === session_date ? 'vx-btn-solid' : 'vx-btn-soft'"
                    @click="loadSession(date)"
                >
                    {{ date }}
                </button>
            </div>
            <p v-else class="text-sm text-navy-muted">{{ t('attendance.admin.empty') }}</p>

            <div v-if="students.length" class="overflow-x-auto border border-navy/10 bg-white">
                <table class="min-w-full divide-y divide-navy/10 text-start text-sm">
                    <thead class="bg-ivory">
                        <tr>
                            <th class="px-4 py-3 font-semibold text-navy">{{ t('attendance.student') }}</th>
                            <th class="px-4 py-3 font-semibold text-navy">{{ t('attendance.status_label') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-navy/10">
                        <tr v-for="student in students" :key="student.id">
                            <td class="px-4 py-3">
                                <p class="font-medium text-navy">{{ student.name }}</p>
                                <p class="text-xs text-navy-muted">{{ student.email }}</p>
                            </td>
                            <td class="px-4 py-3 text-navy">
                                {{ student.status_label || '—' }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </PortalLayout>
</template>
