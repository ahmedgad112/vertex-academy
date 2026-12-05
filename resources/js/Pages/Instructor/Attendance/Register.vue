<script setup>
import FlashMessage from '@/Components/FlashMessage.vue';
import PortalLayout from '@/Layouts/PortalLayout.vue';
import { useLang } from '@/Composables/useLang';
import { useInstructorLinks } from '@/Composables/usePortalLinks';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import axios from 'axios';
import { onBeforeUnmount, ref, watch } from 'vue';

const props = defineProps({
    course: Object,
    batch: Object,
    session_date: String,
    sessions: Array,
    statuses: Array,
    students: Array,
});

const { t } = useLang();
const { links } = useInstructorLinks();

const form = useForm({
    session_date: props.session_date,
    records: props.students.map((student) => ({
        user_id: student.id,
        status: student.status,
    })),
});

const saveState = ref('idle');
const saveTimers = new Map();
const bulkSaveTimer = ref(null);
let savedClearTimer = null;
const AUTOSAVE_DELAY_MS = 400;

watch(
    () => props.students,
    (students) => {
        form.records = students.map((student) => ({
            user_id: student.id,
            status: student.status,
        }));
    },
    { deep: true },
);

watch(
    () => props.session_date,
    (date) => {
        form.session_date = date;
    },
);

const clearPendingTimers = () => {
    saveTimers.forEach((timer) => clearTimeout(timer));
    saveTimers.clear();

    if (bulkSaveTimer.value) {
        clearTimeout(bulkSaveTimer.value);
        bulkSaveTimer.value = null;
    }
};

const markSaving = () => {
    if (savedClearTimer) {
        clearTimeout(savedClearTimer);
        savedClearTimer = null;
    }

    saveState.value = 'saving';
};

const markSaved = () => {
    saveState.value = 'saved';
    savedClearTimer = setTimeout(() => {
        if (saveState.value === 'saved') {
            saveState.value = 'idle';
        }
    }, 1800);
};

const markError = () => {
    saveState.value = 'error';
};

const upsertRecord = async (record) => {
    markSaving();

    try {
        await axios.patch(route('instructor.attendance.upsert', props.batch.id), {
            session_date: form.session_date,
            user_id: record.user_id,
            status: record.status,
        });
        markSaved();
    } catch {
        markError();
    }
};

const queueAutosave = (record) => {
    const existing = saveTimers.get(record.user_id);

    if (existing) {
        clearTimeout(existing);
    }

    const timer = setTimeout(() => {
        saveTimers.delete(record.user_id);
        upsertRecord(record);
    }, AUTOSAVE_DELAY_MS);

    saveTimers.set(record.user_id, timer);
};

const setStatus = (record, status) => {
    if (record.status === status) {
        return;
    }

    record.status = status;
    queueAutosave(record);
};

const loadSession = () => {
    clearPendingTimers();
    saveState.value = 'idle';

    router.get(
        route('instructor.attendance.show', props.batch.id),
        { session_date: form.session_date },
        { preserveState: false, replace: true },
    );
};

const saveAll = async () => {
    clearPendingTimers();
    markSaving();

    try {
        await axios.post(
            route('instructor.attendance.store', props.batch.id),
            {
                session_date: form.session_date,
                records: form.records,
            },
            {
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            },
        );

        markSaved();
    } catch {
        markError();
    }
};

const markAll = (status) => {
    form.records = form.records.map((record) => ({ ...record, status }));

    if (bulkSaveTimer.value) {
        clearTimeout(bulkSaveTimer.value);
    }

    bulkSaveTimer.value = setTimeout(() => {
        bulkSaveTimer.value = null;
        saveAll();
    }, AUTOSAVE_DELAY_MS);
};

onBeforeUnmount(() => {
    clearPendingTimers();

    if (savedClearTimer) {
        clearTimeout(savedClearTimer);
    }
});
</script>

<template>
    <Head :title="t('attendance.instructor.register')" />

    <PortalLayout portal="instructor" :title="t('portal.instructor')" :links="links">
        <template #header>
            <div class="flex flex-col gap-3 lg:flex-row lg:items-end lg:justify-between">
                <div>
                    <Link :href="route('instructor.attendance.index', course.id)" class="vx-mono-label">
                        ← {{ t('attendance.instructor.title') }}
                    </Link>
                    <h2 class="mt-1 font-display text-3xl font-semibold text-vx-ink">
                        {{ t('attendance.instructor.register') }}
                    </h2>
                    <p class="mt-1 text-sm text-vx-muted">{{ course.title }} · {{ batch.name }}</p>
                </div>
                <div class="flex items-center gap-3">
                    <p
                        class="text-xs font-medium transition"
                        :class="{
                            'text-vx-muted': saveState === 'idle' || saveState === 'saving',
                            'text-vx-accent': saveState === 'saved',
                            'text-red-600': saveState === 'error',
                            'opacity-70': saveState === 'saving',
                        }"
                        aria-live="polite"
                    >
                        <span v-if="saveState === 'saving'">{{ t('attendance.autosave.saving') }}</span>
                        <span v-else-if="saveState === 'saved'">{{ t('attendance.autosave.saved') }}</span>
                        <span v-else-if="saveState === 'error'">{{ t('attendance.autosave.error') }}</span>
                    </p>
                    <button
                        type="button"
                        class="vx-btn vx-btn-outline"
                        :disabled="saveState === 'saving'"
                        @click="saveAll()"
                    >
                        {{ t('attendance.instructor.save') }}
                    </button>
                </div>
            </div>
        </template>

        <div class="space-y-6 px-4 py-8 sm:px-6 lg:px-8">
            <FlashMessage />

            <div class="vx-card flex flex-col gap-4 p-5 lg:flex-row lg:items-end lg:justify-between">
                <div>
                    <label class="vx-mono-label" for="session_date">{{ t('attendance.session_date') }}</label>
                    <input
                        id="session_date"
                        v-model="form.session_date"
                        type="date"
                        class="mt-2 block rounded-md border-vx-line/30 bg-vx-bg text-sm text-vx-ink"
                        @change="loadSession"
                    />
                </div>
                <div class="flex flex-wrap gap-2">
                    <button type="button" class="vx-btn vx-btn-sm vx-btn-soft" @click="markAll('present')">
                        {{ t('attendance.mark_all_present') }}
                    </button>
                    <button type="button" class="vx-btn vx-btn-sm vx-btn-outline" @click="markAll('absent')">
                        {{ t('attendance.mark_all_absent') }}
                    </button>
                </div>
            </div>

            <div v-if="sessions.length" class="flex flex-wrap gap-2">
                <button
                    v-for="date in sessions"
                    :key="date"
                    type="button"
                    class="vx-btn vx-btn-sm"
                    :class="date === form.session_date ? 'vx-btn-solid' : 'vx-btn-soft'"
                    @click="form.session_date = date; loadSession()"
                >
                    {{ date }}
                </button>
            </div>

            <div v-if="students.length" class="overflow-x-auto border border-vx-line/20 bg-vx-surface">
                <table class="min-w-full divide-y divide-vx-line/15 text-start text-sm">
                    <thead class="bg-vx-elevated/40">
                        <tr>
                            <th class="px-4 py-3 font-semibold text-vx-ink">{{ t('attendance.student') }}</th>
                            <th class="px-4 py-3 font-semibold text-vx-ink">{{ t('attendance.id_passport') }}</th>
                            <th class="px-4 py-3 font-semibold text-vx-ink">{{ t('attendance.status_label') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-vx-line/15">
                        <tr v-for="(record, index) in form.records" :key="record.user_id">
                            <td class="px-4 py-3">
                                <p class="font-medium text-vx-ink">{{ students[index]?.name }}</p>
                                <p class="text-xs text-vx-muted">{{ students[index]?.email }}</p>
                            </td>
                            <td class="px-4 py-3 font-mono text-vx-ink">
                                {{ students[index]?.id_passport || '—' }}
                            </td>
                            <td class="px-4 py-3">
                                <div class="inline-flex rounded-lg border border-vx-line/25 p-1">
                                    <button
                                        v-for="status in statuses"
                                        :key="status.value"
                                        type="button"
                                        class="rounded-md px-3 py-1.5 text-xs font-semibold transition"
                                        :class="
                                            record.status === status.value
                                                ? status.value === 'absent'
                                                    ? 'bg-red-600 text-white'
                                                    : status.value === 'late'
                                                      ? 'bg-vx-gold text-vx-primary-ink'
                                                      : 'bg-vx-accent text-vx-accent-ink'
                                                : 'text-vx-muted hover:text-vx-ink'
                                        "
                                        @click="setStatus(record, status.value)"
                                    >
                                        {{ status.label }}
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <p v-else class="vx-card p-6 text-sm text-vx-muted">{{ t('attendance.instructor.no_students') }}</p>
        </div>
    </PortalLayout>
</template>
