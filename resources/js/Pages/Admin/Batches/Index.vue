<script setup>
import PortalLayout from '@/Layouts/PortalLayout.vue';
import ViewModeToggle from '@/Components/ViewModeToggle.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import { useAdminLinks } from '@/Composables/useAdminLinks';
import { useListViewMode } from '@/Composables/useListViewMode';
import { useLang } from '@/Composables/useLang';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    batches: Array,
    courses: Array,
});

const page = usePage();
const { links } = useAdminLinks();
const { t } = useLang();
const { viewMode } = useListViewMode('admin.batches');

const form = useForm({
    course_id: '',
    name: '',
});

const nextNumber = computed(() => {
    if (!form.course_id) return null;

    const numbers = props.batches
        .filter((batch) => batch.course_id === Number(form.course_id))
        .map((batch) => batch.number);

    return (numbers.length ? Math.max(...numbers) : 0) + 1;
});

const createBatch = () => {
    form.post(route('admin.batches.store'), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
};
</script>

<template>
    <Head title="Batches · Admin" />

    <PortalLayout portal="admin" title="Admin Portal" :links="links">
        <template #header>
            <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.2em] text-gold-muted rtl:tracking-normal">Cohorts</p>
                    <h2 class="mt-1 font-display text-3xl font-semibold text-navy">Batches</h2>
                </div>
                <ViewModeToggle v-model="viewMode" />
            </div>
        </template>

        <div class="px-4 py-8 sm:px-6 lg:px-8">
            <div v-if="page.props.flash?.success" class="mb-5 border border-teal/30 bg-teal-mist px-4 py-3 text-sm text-teal-dark">
                {{ page.props.flash.success }}
            </div>

            <form class="flex max-w-3xl flex-wrap items-end gap-4 border border-navy/10 bg-white p-6" @submit.prevent="createBatch">
                <div class="min-w-[14rem] flex-1">
                    <InputLabel for="course_id" value="Course" />
                    <select
                        id="course_id"
                        v-model="form.course_id"
                        required
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-navy focus:ring-navy"
                    >
                        <option value="" disabled>Select a course</option>
                        <option v-for="course in courses" :key="course.id" :value="course.id">{{ course.title }}</option>
                    </select>
                    <InputError class="mt-2" :message="form.errors.course_id" />
                </div>

                <div class="min-w-[12rem]">
                    <InputLabel for="name" value="Name (optional)" />
                    <TextInput
                        id="name"
                        v-model="form.name"
                        type="text"
                        class="mt-1 block w-full"
                        :placeholder="nextNumber ? `Batch ${nextNumber}` : 'Batch name'"
                    />
                    <InputError class="mt-2" :message="form.errors.name" />
                </div>

                <PrimaryButton :disabled="form.processing || !form.course_id">Create batch</PrimaryButton>

                <p v-if="nextNumber" class="basis-full text-sm text-navy-muted">
                    The new batch will be number {{ nextNumber }} of this course.
                </p>
            </form>

            <div v-if="viewMode === 'cards'" class="mt-8 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                <article
                    v-for="batch in batches"
                    :key="batch.id"
                    class="border border-navy/10 bg-white p-5"
                >
                    <p class="font-display text-xl font-semibold text-navy">{{ batch.name }}</p>
                    <p class="mt-1 text-sm text-navy-muted">{{ batch.course || '—' }}</p>
                    <dl class="mt-4 space-y-2 text-sm">
                        <div class="flex justify-between gap-3">
                            <dt class="text-navy-muted">Students</dt>
                            <dd class="text-navy">{{ batch.students }}</dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-navy-muted">Certificates</dt>
                            <dd class="text-navy">{{ batch.certificates }}</dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-navy-muted">Created</dt>
                            <dd class="text-navy">{{ batch.created_at }}</dd>
                        </div>
                    </dl>
                    <Link
                        :href="route('admin.batches.attendance', batch.id)"
                        class="vx-btn vx-btn-sm vx-btn-soft mt-4"
                    >
                        {{ t('attendance.admin.title') }}
                    </Link>
                </article>
                <p v-if="!batches.length" class="text-sm text-navy-muted">No batches yet.</p>
            </div>

            <div v-else class="mt-8 overflow-x-auto border border-navy/10 bg-white">
                <table class="min-w-full text-sm">
                    <thead class="bg-ivory text-xs uppercase tracking-[0.14em] text-navy-muted">
                        <tr>
                            <th class="px-4 py-3 text-start">Batch</th>
                            <th class="px-4 py-3 text-start">Course</th>
                            <th class="px-4 py-3 text-start">Students</th>
                            <th class="px-4 py-3 text-start">Certificates</th>
                            <th class="px-4 py-3 text-start">Created</th>
                            <th class="px-4 py-3 text-start">{{ t('applicants.action') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-navy/10">
                        <tr v-for="batch in batches" :key="batch.id">
                            <td class="px-4 py-3 font-semibold text-navy">{{ batch.name }}</td>
                            <td class="px-4 py-3 text-navy-muted">{{ batch.course || '—' }}</td>
                            <td class="px-4 py-3 text-navy-muted">{{ batch.students }}</td>
                            <td class="px-4 py-3 text-navy-muted">{{ batch.certificates }}</td>
                            <td class="px-4 py-3 text-navy-muted">{{ batch.created_at }}</td>
                            <td class="px-4 py-3">
                                <Link
                                    :href="route('admin.batches.attendance', batch.id)"
                                    class="vx-btn vx-btn-sm vx-btn-ghost"
                                >
                                    {{ t('attendance.admin.title') }}
                                </Link>
                            </td>
                        </tr>
                        <tr v-if="!batches.length">
                            <td colspan="6" class="px-4 py-6 text-center text-navy-muted">No batches yet.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </PortalLayout>
</template>
