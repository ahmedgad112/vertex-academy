<script setup>
import PortalLayout from '@/Layouts/PortalLayout.vue';
import ViewModeToggle from '@/Components/ViewModeToggle.vue';
import AppButton from '@/Components/AppButton.vue';
import InputError from '@/Components/InputError.vue';
import { useAdminLinks } from '@/Composables/useAdminLinks';
import { useListViewMode } from '@/Composables/useListViewMode';
import { useLang } from '@/Composables/useLang';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    courses: { type: Array, default: () => [] },
    batch: Object,
    summary: Object,
    students: Array,
    availableStudents: { type: Array, default: () => [] },
});

const coursesLabel = computed(() =>
    (props.courses || []).map((course) => course.title).filter(Boolean).join(' · ') || '—',
);

const page = usePage();
const { links } = useAdminLinks();
const { t } = useLang();
const { viewMode } = useListViewMode('admin.batches.attendance');
const addOpen = ref(false);

const addForm = useForm({
    user_id: '',
});

const initials = (name) => {
    const parts = String(name || '')
        .trim()
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2);

    if (!parts.length) {
        return '?';
    }

    return parts.map((part) => part.charAt(0).toUpperCase()).join('');
};

const studentsCountLabel = computed(() =>
    t('attendance.learners_count', { count: props.students.length }),
);

const addStudent = () => {
    addForm.post(route('admin.batches.learners.store', props.batch.id), {
        preserveScroll: true,
        onSuccess: () => {
            addForm.reset();
            addOpen.value = false;
        },
    });
};
</script>

<template>
    <Head :title="`${t('attendance.admin.title')} · ${batch.name}`" />

    <PortalLayout portal="admin" :title="t('portal.admin')" :links="links">
        <template #header>
            <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <Link
                        :href="route('admin.batches.show', batch.id)"
                        class="text-xs font-semibold uppercase tracking-[0.2em] text-gold-muted rtl:tracking-normal"
                    >
                        ← {{ batch.name }}
                    </Link>
                    <h2 class="mt-1 font-display text-3xl font-semibold text-navy">
                        {{ t('attendance.admin.title') }}
                    </h2>
                    <p class="mt-1 text-sm text-navy-muted">
                        {{ coursesLabel }} · {{ batch.name }} · {{ studentsCountLabel }}
                    </p>
                </div>
                <ViewModeToggle v-model="viewMode" />
            </div>
        </template>

        <div class="space-y-6 px-4 py-8 sm:px-6 lg:px-8">
            <div
                v-if="page.props.flash?.success"
                class="border border-teal/30 bg-teal-mist px-4 py-3 text-sm text-teal-dark"
            >
                {{ page.props.flash.success }}
            </div>

            <div class="grid gap-4 md:grid-cols-4">
                <div class="border border-navy/10 bg-white p-4">
                    <p class="text-xs uppercase tracking-[0.14em] text-navy-muted">{{ t('attendance.summary.sessions') }}</p>
                    <p class="mt-2 font-display text-3xl text-navy">{{ summary.sessions }}</p>
                </div>
                <div class="border border-navy/10 bg-white p-4">
                    <p class="text-xs uppercase tracking-[0.14em] text-navy-muted">{{ t('admin.batches.learners') }}</p>
                    <p class="mt-2 font-display text-3xl text-navy">{{ summary.students }}</p>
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

            <section class="overflow-hidden border border-navy/10 bg-white">
                <button
                    type="button"
                    class="flex w-full items-center gap-4 p-5 text-start transition hover:bg-ivory/80"
                    :aria-expanded="addOpen"
                    @click="addOpen = !addOpen"
                >
                    <span class="min-w-0 flex-1">
                        <span class="block font-display text-xl font-semibold text-navy">
                            {{ t('admin.batches.add_learner.title') }}
                        </span>
                        <span class="mt-0.5 block text-sm text-navy-muted">
                            {{ t('admin.batches.add_learner.lead', { batch: batch.name }) }}
                        </span>
                    </span>
                    <svg
                        class="h-5 w-5 shrink-0 text-navy-muted transition-transform"
                        :class="{ 'rotate-180': addOpen }"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.8"
                        aria-hidden="true"
                    >
                        <path d="M6 9l6 6 6-6" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </button>

                <div v-if="addOpen" class="space-y-4 border-t border-navy/10 p-5">
                    <p v-if="!availableStudents.length" class="text-sm text-navy-muted">
                        {{ t('admin.batches.add_learner.empty') }}
                    </p>

                    <form v-else class="flex flex-col gap-4 lg:flex-row lg:items-end" @submit.prevent="addStudent">
                        <div class="min-w-0 flex-1">
                            <label
                                class="text-xs font-semibold uppercase tracking-[0.14em] text-gold-muted"
                                for="batch_add_user_id"
                            >
                                {{ t('admin.batches.add_learner.learner') }}
                            </label>
                            <select
                                id="batch_add_user_id"
                                v-model="addForm.user_id"
                                class="mt-2 block w-full rounded-sm border-navy/20 bg-white text-sm text-navy"
                                required
                            >
                                <option disabled value="">{{ t('admin.batches.add_learner.learner_ph') }}</option>
                                <option v-for="student in availableStudents" :key="student.id" :value="student.id">
                                    {{ student.name }} · {{ student.email }}
                                </option>
                            </select>
                            <InputError class="mt-1" :message="addForm.errors.user_id || page.props.errors?.user_id" />
                        </div>

                        <AppButton type="submit" :disabled="addForm.processing || !addForm.user_id">
                            {{ t('admin.batches.add_learner.submit') }}
                        </AppButton>
                    </form>
                    <InputError :message="page.props.errors?.course" />
                </div>
            </section>

            <section>
                <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <h3 class="font-display text-xl font-semibold text-navy">
                            {{ t('attendance.admin.learners_heading') }}
                        </h3>
                        <p class="mt-1 text-sm text-navy-muted">{{ t('attendance.admin.learners_lead') }}</p>
                    </div>
                </div>

                <div v-if="!students.length" class="mt-4 border border-navy/10 bg-white px-4 py-6 text-sm text-navy-muted">
                    {{ t('attendance.instructor.no_learners') }}
                </div>

                <div v-else-if="viewMode === 'cards'" class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    <Link
                        v-for="student in students"
                        :key="student.id"
                        :href="route('admin.batches.attendance.student', [batch.id, student.id])"
                        class="border border-navy/10 bg-white p-5 transition hover:border-navy/25 hover:bg-ivory/50"
                    >
                        <div class="flex items-start gap-3">
                            <img
                                v-if="student.photo_url"
                                :src="student.photo_url"
                                :alt="student.name"
                                class="h-12 w-12 rounded-full object-cover"
                            />
                            <div
                                v-else
                                class="flex h-12 w-12 items-center justify-center rounded-full bg-navy/10 text-sm font-semibold text-navy"
                                aria-hidden="true"
                            >
                                {{ initials(student.name) }}
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="font-display text-lg font-semibold text-navy">{{ student.name }}</p>
                                <p class="truncate text-xs text-navy-muted">{{ student.email }}</p>
                                <p v-if="student.affiliation" class="mt-1 truncate text-xs text-navy-muted">
                                    {{ student.affiliation }}
                                </p>
                            </div>
                        </div>
                        <div class="mt-4 flex items-end justify-between gap-3">
                            <p class="text-xs text-navy-muted">
                                {{ student.attended }} / {{ student.total_sessions }}
                            </p>
                            <p class="font-display text-2xl font-semibold text-navy">{{ student.attendance_percent }}%</p>
                        </div>
                    </Link>
                </div>

                <div v-else class="mt-4 overflow-x-auto border border-navy/10 bg-white">
                    <table class="min-w-full divide-y divide-navy/10 text-start text-sm">
                        <thead class="bg-ivory">
                            <tr>
                                <th class="px-4 py-3 font-semibold text-navy">{{ t('attendance.learner') }}</th>
                                <th class="px-4 py-3 font-semibold text-navy">{{ t('attendance.summary.attended') }}</th>
                                <th class="px-4 py-3 font-semibold text-navy">{{ t('attendance.summary.progress') }}</th>
                                <th class="px-4 py-3 font-semibold text-navy">{{ t('applicants.action') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-navy/10">
                            <tr v-for="student in students" :key="student.id">
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        <img
                                            v-if="student.photo_url"
                                            :src="student.photo_url"
                                            :alt="student.name"
                                            class="h-9 w-9 rounded-full object-cover"
                                        />
                                        <div
                                            v-else
                                            class="flex h-9 w-9 items-center justify-center rounded-full bg-navy/10 text-xs font-semibold text-navy"
                                            aria-hidden="true"
                                        >
                                            {{ initials(student.name) }}
                                        </div>
                                        <div>
                                            <p class="font-medium text-navy">{{ student.name }}</p>
                                            <p class="text-xs text-navy-muted">
                                                {{ student.email }}
                                                <span v-if="student.affiliation"> · {{ student.affiliation }}</span>
                                            </p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-navy">
                                    {{ student.attended }} / {{ student.total_sessions }}
                                </td>
                                <td class="px-4 py-3 font-semibold text-navy">{{ student.attendance_percent }}%</td>
                                <td class="px-4 py-3">
                                    <AppButton
                                        :href="route('admin.batches.attendance.student', [batch.id, student.id])"
                                        variant="soft"
                                        size="sm"
                                    >
                                        {{ t('admin.batches.open') }}
                                    </AppButton>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </PortalLayout>
</template>
