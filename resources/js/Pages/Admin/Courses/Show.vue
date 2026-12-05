<script setup>
import DangerButton from '@/Components/DangerButton.vue';
import InputError from '@/Components/InputError.vue';
import PortalLayout from '@/Layouts/PortalLayout.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { useAdminLinks } from '@/Composables/useAdminLinks';
import { useLang } from '@/Composables/useLang';
import AddWeekDialog from './Partials/AddWeekDialog.vue';
import WeekFolder from './Partials/WeekFolder.vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    course: Object,
    students: Array,
    availableStudents: { type: Array, default: () => [] },
    batches: Array,
    courseCertificates: { type: Array, default: () => [] },
    weeks: Array,
    maxUpload: String,
    can: Object,
});

const page = usePage();
const { links } = useAdminLinks();

const form = useForm({});

const enrollForm = useForm({
    user_id: '',
    batch_id: '',
});

const publishForm = useForm({
    user_ids: [],
});

const unpublishForm = useForm({
    user_ids: [],
});

const { t } = useLang();

const showAddWeek = ref(false);
const enrollOpen = ref(false);
const certificatesOpen = ref(false);
const studentsOpen = ref(true);

const unpublishedCertificates = computed(() =>
    props.courseCertificates.filter((certificate) => !certificate.published),
);

const publishedCertificates = computed(() =>
    props.courseCertificates.filter((certificate) => certificate.published),
);

const publishedCount = computed(() => publishedCertificates.value.length);

const allUnpublishedSelected = computed(
    () =>
        unpublishedCertificates.value.length > 0 &&
        unpublishedCertificates.value.every((certificate) =>
            publishForm.user_ids.includes(certificate.user_id),
        ),
);

const allPublishedSelected = computed(
    () =>
        publishedCertificates.value.length > 0 &&
        publishedCertificates.value.every((certificate) =>
            unpublishForm.user_ids.includes(certificate.user_id),
        ),
);

const generate = () => {
    form.post(route('admin.courses.certificates.generate', props.course.id), {
        preserveScroll: true,
        onSuccess: () => {
            certificatesOpen.value = true;
        },
    });
};

const togglePublishAll = () => {
    if (allUnpublishedSelected.value) {
        publishForm.user_ids = [];
        return;
    }

    publishForm.user_ids = unpublishedCertificates.value.map((certificate) => certificate.user_id);
};

const toggleUnpublishAll = () => {
    if (allPublishedSelected.value) {
        unpublishForm.user_ids = [];
        return;
    }

    unpublishForm.user_ids = publishedCertificates.value.map((certificate) => certificate.user_id);
};

const togglePublishUser = (userId) => {
    if (publishForm.user_ids.includes(userId)) {
        publishForm.user_ids = publishForm.user_ids.filter((id) => id !== userId);
        return;
    }

    publishForm.user_ids = [...publishForm.user_ids, userId];
};

const toggleUnpublishUser = (userId) => {
    if (unpublishForm.user_ids.includes(userId)) {
        unpublishForm.user_ids = unpublishForm.user_ids.filter((id) => id !== userId);
        return;
    }

    unpublishForm.user_ids = [...unpublishForm.user_ids, userId];
};

const publishSelected = () => {
    if (!publishForm.user_ids.length) {
        return;
    }

    if (!window.confirm(t('admin.certificates.publish.confirm', { count: publishForm.user_ids.length }))) {
        return;
    }

    publishForm.post(route('admin.courses.certificates.publish', props.course.id), {
        preserveScroll: true,
        onSuccess: () => {
            publishForm.reset();
            publishForm.user_ids = [];
        },
    });
};

const unpublishSelected = () => {
    if (!unpublishForm.user_ids.length) {
        return;
    }

    if (!window.confirm(t('admin.certificates.unpublish.confirm', { count: unpublishForm.user_ids.length }))) {
        return;
    }

    unpublishForm.post(route('admin.courses.certificates.unpublish', props.course.id), {
        preserveScroll: true,
        onSuccess: () => {
            unpublishForm.reset();
            unpublishForm.user_ids = [];
        },
    });
};

const enrollStudent = () => {
    enrollForm
        .transform((data) => ({
            user_id: data.user_id === '' ? null : Number(data.user_id),
            batch_id: data.batch_id === '' ? null : Number(data.batch_id),
        }))
        .post(route('admin.courses.enroll', props.course.id), {
            preserveScroll: true,
            onSuccess: () => {
                enrollForm.reset();
                enrollOpen.value = false;
            },
        });
};

const issuedCount = computed(() => props.students.filter((student) => student.certificate_serial).length);

const details = computed(() => [
    { label: 'Type', value: props.course.type_label },
    { label: 'Status', value: props.course.status_label },
    { label: 'Price', value: props.course.price_label },
    { label: 'Duration', value: props.course.duration_hours ? `${props.course.duration_hours} hours` : '—' },
    { label: 'Start date', value: props.course.starts_at || '—' },
    { label: 'End date', value: props.course.ends_at || '—' },
    { label: 'Seats', value: props.course.capacity ?? 'Unlimited' },
    { label: 'Instructor', value: props.course.instructor?.name || '—' },
]);
</script>

<template>
    <Head :title="`${course.title} · Admin`" />

    <PortalLayout portal="admin" :title="t('portal.admin')" :links="links">
        <template #header>
            <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <Link :href="route('admin.courses.index')" class="text-xs font-semibold uppercase tracking-[0.2em] text-gold-muted">
                        ← Courses
                    </Link>
                    <h2 class="mt-1 font-display text-3xl font-semibold text-navy">{{ course.title }}</h2>
                </div>
                <Link
                    :href="route('admin.courses.edit', course.id)"
                    class="inline-flex rounded-sm border border-navy/20 px-4 py-2 text-xs font-semibold uppercase tracking-[0.16em] text-navy"
                >
                    Edit course
                </Link>
            </div>
        </template>

        <div class="space-y-6 px-4 py-8 sm:px-6 lg:px-8">
            <div v-if="page.props.flash?.success" class="border border-teal/30 bg-teal-mist px-4 py-3 text-sm text-teal-dark">
                {{ page.props.flash.success }}
            </div>

            <section class="border border-navy/10 bg-white p-6">
                <p v-if="course.summary" class="max-w-3xl whitespace-pre-line text-sm text-navy-muted">{{ course.summary }}</p>

                <dl class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4" :class="course.summary ? 'mt-5' : ''">
                    <div v-for="detail in details" :key="detail.label">
                        <dt class="text-xs font-semibold uppercase tracking-[0.14em] text-gold-muted">{{ detail.label }}</dt>
                        <dd class="mt-1 text-sm font-semibold text-navy">{{ detail.value }}</dd>
                    </div>
                </dl>
            </section>

            <section v-if="can.generateCertificates" class="border border-navy/10 bg-white overflow-hidden">
                <div class="flex flex-wrap items-center justify-between gap-4 border-b border-navy/10 p-5">
                    <div class="min-w-0">
                        <h3 class="font-display text-xl font-semibold text-navy">{{ t('admin.certificates.section_title') }}</h3>
                        <p class="mt-1 text-sm text-navy-muted">
                            {{ t('admin.certificates.section_lead', { issued: issuedCount, published: publishedCount, students: students.length }) }}
                        </p>
                        <ul v-if="batches.length" class="mt-2 text-sm text-navy-muted">
                            <li v-for="batch in batches" :key="batch.id">
                                {{ batch.name }} · {{ batch.students }} students ·
                                {{ t('admin.certificates.batch_counts', { total: batch.certificates, published: batch.published_certificates }) }}
                                <Link
                                    v-if="batch.certificates"
                                    :href="route('admin.certificates.index', { batch: batch.id })"
                                    class="ms-2 font-semibold text-teal underline"
                                >
                                    {{ t('admin.certificates.view') }}
                                </Link>
                            </li>
                        </ul>
                        <p v-else class="mt-2 text-sm text-red-700">{{ t('admin.certificates.no_batch') }}</p>
                    </div>

                    <form @submit.prevent="generate">
                        <PrimaryButton :disabled="form.processing || !batches.length">
                            {{ t('admin.certificates.generate') }}
                        </PrimaryButton>
                        <InputError class="mt-2" :message="page.props.errors?.certificates" />
                    </form>
                </div>

                <div v-if="courseCertificates.length">
                    <button
                        type="button"
                        class="flex w-full items-center gap-4 p-5 text-start transition hover:bg-ivory/80"
                        :aria-expanded="certificatesOpen"
                        @click="certificatesOpen = !certificatesOpen"
                    >
                        <span class="min-w-0 flex-1">
                            <span class="block font-display text-lg font-semibold text-navy">
                                {{ t('admin.certificates.publish.title') }}
                            </span>
                            <span class="mt-0.5 block text-sm text-navy-muted">
                                {{ t('admin.certificates.publish.lead') }}
                                · {{ t('admin.certificates.publish.list_count', { count: courseCertificates.length }) }}
                            </span>
                        </span>
                        <svg
                            class="h-5 w-5 shrink-0 text-navy-muted transition-transform"
                            :class="{ 'rotate-180': certificatesOpen }"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.8"
                            aria-hidden="true"
                        >
                            <path d="M6 9l6 6 6-6" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </button>

                    <div v-if="certificatesOpen" class="space-y-4 border-t border-navy/10 p-5">
                        <div class="flex flex-wrap items-center gap-3">
                            <PrimaryButton
                                type="button"
                                :disabled="publishForm.processing || !publishForm.user_ids.length"
                                @click="publishSelected"
                            >
                                {{ t('admin.certificates.publish.submit', { count: publishForm.user_ids.length }) }}
                            </PrimaryButton>
                            <DangerButton
                                type="button"
                                :disabled="unpublishForm.processing || !unpublishForm.user_ids.length"
                                @click="unpublishSelected"
                            >
                                {{ t('admin.certificates.unpublish.submit', { count: unpublishForm.user_ids.length }) }}
                            </DangerButton>
                        </div>
                        <InputError :message="publishForm.errors.user_ids || unpublishForm.errors.user_ids || page.props.errors?.user_ids" />

                        <div class="overflow-x-auto border border-navy/10">
                            <table class="min-w-full divide-y divide-navy/10 text-start text-sm">
                                <thead class="bg-ivory">
                                    <tr>
                                        <th class="px-4 py-3">
                                            <label class="inline-flex items-center gap-2 font-semibold text-navy">
                                                <input
                                                    type="checkbox"
                                                    class="rounded border-navy/30"
                                                    :disabled="!unpublishedCertificates.length"
                                                    :checked="allUnpublishedSelected"
                                                    @change="togglePublishAll"
                                                />
                                                {{ t('admin.certificates.publish.select_all') }}
                                            </label>
                                        </th>
                                        <th class="px-4 py-3">
                                            <label class="inline-flex items-center gap-2 font-semibold text-navy">
                                                <input
                                                    type="checkbox"
                                                    class="rounded border-navy/30"
                                                    :disabled="!publishedCertificates.length"
                                                    :checked="allPublishedSelected"
                                                    @change="toggleUnpublishAll"
                                                />
                                                {{ t('admin.certificates.unpublish.select_all') }}
                                            </label>
                                        </th>
                                        <th class="px-4 py-3 font-semibold text-navy">{{ t('admin.certificates.publish.student') }}</th>
                                        <th class="px-4 py-3 font-semibold text-navy">{{ t('admin.certificates.publish.batch') }}</th>
                                        <th class="px-4 py-3 font-semibold text-navy">{{ t('admin.certificates.publish.status') }}</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-navy/10">
                                    <tr v-for="certificate in courseCertificates" :key="certificate.id">
                                        <td class="px-4 py-3">
                                            <input
                                                v-if="!certificate.published"
                                                type="checkbox"
                                                class="rounded border-navy/30"
                                                :checked="publishForm.user_ids.includes(certificate.user_id)"
                                                @change="togglePublishUser(certificate.user_id)"
                                            />
                                            <span v-else class="text-xs text-navy-muted">—</span>
                                        </td>
                                        <td class="px-4 py-3">
                                            <input
                                                v-if="certificate.published"
                                                type="checkbox"
                                                class="rounded border-navy/30"
                                                :checked="unpublishForm.user_ids.includes(certificate.user_id)"
                                                @change="toggleUnpublishUser(certificate.user_id)"
                                            />
                                            <span v-else class="text-xs text-navy-muted">—</span>
                                        </td>
                                        <td class="px-4 py-3">
                                            <p class="font-medium text-navy">{{ certificate.name }}</p>
                                            <p class="text-xs text-navy-muted">{{ certificate.email }}</p>
                                        </td>
                                        <td class="px-4 py-3 text-navy-muted">{{ certificate.batch || '—' }}</td>
                                        <td class="px-4 py-3">
                                            <span
                                                class="rounded-sm px-2 py-0.5 text-[0.65rem] font-semibold uppercase tracking-[0.1em]"
                                                :class="
                                                    certificate.published
                                                        ? 'bg-teal-mist text-teal-dark'
                                                        : 'bg-ivory text-navy-muted'
                                                "
                                            >
                                                {{
                                                    certificate.published
                                                        ? t('admin.certificates.publish.published')
                                                        : t('admin.certificates.publish.draft')
                                                }}
                                            </span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </section>

            <section class="space-y-4">
                <div>
                    <h3 class="font-display text-xl font-semibold text-navy">Course content</h3>
                    <p class="mt-1 text-sm text-navy-muted">
                        Weeks (folders) with their lectures and files. You see the content of every instructor of this course and can change or delete any of it.
                    </p>
                </div>

                <button
                    type="button"
                    class="flex w-full items-center justify-center gap-2 rounded-xl border border-dashed border-vx-accent/50 bg-vx-accent/5 px-5 py-4 text-sm font-semibold text-vx-accent transition hover:border-vx-accent hover:bg-vx-accent/10"
                    @click="showAddWeek = true"
                >
                    <span aria-hidden="true">+</span>
                    {{ t('instructor.content.add_week') }}
                </button>

                <WeekFolder v-for="(week, index) in weeks" :key="week.id" :week="week" :index="index + 1" :max-upload="maxUpload" />

                <p v-if="!weeks.length" class="vx-card p-6 text-sm text-vx-muted">{{ t('instructor.content.empty') }}</p>

                <AddWeekDialog
                    :show="showAddWeek"
                    :course-id="course.id"
                    :suggested-title="`Week ${weeks.length + 1}`"
                    @close="showAddWeek = false"
                />
            </section>

            <section class="border border-navy/10 bg-white overflow-hidden">
                <button
                    type="button"
                    class="flex w-full items-center gap-4 p-5 text-start transition hover:bg-ivory/80"
                    :aria-expanded="enrollOpen"
                    @click="enrollOpen = !enrollOpen"
                >
                    <span class="min-w-0 flex-1">
                        <span class="block font-display text-xl font-semibold text-navy">
                            {{ t('admin.courses.enroll.title') }}
                        </span>
                        <span class="mt-0.5 block text-sm text-navy-muted">
                            {{ t('admin.courses.enroll.lead') }}
                        </span>
                    </span>
                    <svg
                        class="h-5 w-5 shrink-0 text-navy-muted transition-transform"
                        :class="{ 'rotate-180': enrollOpen }"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.8"
                        aria-hidden="true"
                    >
                        <path d="M6 9l6 6 6-6" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </button>

                <div v-if="enrollOpen" class="space-y-4 border-t border-navy/10 p-5">
                    <p v-if="!availableStudents.length" class="text-sm text-navy-muted">
                        {{ t('admin.courses.enroll.empty') }}
                    </p>

                    <form v-else class="flex flex-col gap-4 lg:flex-row lg:items-end" @submit.prevent="enrollStudent">
                        <div class="min-w-0 flex-1">
                            <label class="text-xs font-semibold uppercase tracking-[0.14em] text-gold-muted" for="enroll_user_id">
                                {{ t('admin.courses.enroll.student') }}
                            </label>
                            <select
                                id="enroll_user_id"
                                v-model="enrollForm.user_id"
                                class="mt-2 block w-full rounded-sm border-navy/20 bg-white text-sm text-navy"
                                required
                            >
                                <option disabled value="">{{ t('admin.courses.enroll.student_ph') }}</option>
                                <option v-for="student in availableStudents" :key="student.id" :value="student.id">
                                    {{ student.name }} · {{ student.email }}
                                </option>
                            </select>
                            <InputError class="mt-1" :message="enrollForm.errors.user_id || page.props.errors?.user_id" />
                        </div>

                        <div class="w-full lg:w-56">
                            <label class="text-xs font-semibold uppercase tracking-[0.14em] text-gold-muted" for="enroll_batch_id">
                                {{ t('admin.courses.enroll.batch') }}
                            </label>
                            <select
                                id="enroll_batch_id"
                                v-model="enrollForm.batch_id"
                                class="mt-2 block w-full rounded-sm border-navy/20 bg-white text-sm text-navy"
                            >
                                <option value="">{{ t('admin.courses.enroll.batch_none') }}</option>
                                <option v-for="batch in batches" :key="batch.id" :value="batch.id">
                                    {{ batch.name }}
                                </option>
                            </select>
                            <InputError class="mt-1" :message="enrollForm.errors.batch_id || page.props.errors?.batch_id" />
                        </div>

                        <PrimaryButton type="submit" :disabled="enrollForm.processing || !enrollForm.user_id">
                            {{ t('admin.courses.enroll.submit') }}
                        </PrimaryButton>
                    </form>
                    <InputError :message="page.props.errors?.course" />
                </div>
            </section>

            <section class="border border-navy/10 bg-white overflow-hidden">
                <button
                    type="button"
                    class="flex w-full items-center gap-4 p-5 text-start transition hover:bg-ivory/80"
                    :aria-expanded="studentsOpen"
                    @click="studentsOpen = !studentsOpen"
                >
                    <span class="min-w-0 flex-1">
                        <span class="block font-display text-xl font-semibold text-navy">
                            {{ t('admin.courses.enrolled.title', { count: students.length }) }}
                        </span>
                        <span class="mt-0.5 block text-sm text-navy-muted">
                            {{ t('admin.courses.enrolled.lead') }}
                        </span>
                    </span>
                    <svg
                        class="h-5 w-5 shrink-0 text-navy-muted transition-transform"
                        :class="{ 'rotate-180': studentsOpen }"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.8"
                        aria-hidden="true"
                    >
                        <path d="M6 9l6 6 6-6" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </button>

                <div v-if="studentsOpen" class="border-t border-navy/10 p-5">
                    <p v-if="!students.length" class="text-sm text-navy-muted">
                        {{ t('admin.courses.enrolled.empty') }}
                    </p>

                    <div v-else class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4">
                        <article v-for="student in students" :key="student.id" class="border border-navy/10 bg-white p-4">
                            <div class="flex items-start justify-between gap-2">
                                <h4 class="min-w-0 break-words font-semibold text-navy">{{ student.name }}</h4>
                                <span class="shrink-0 rounded-sm bg-teal-mist px-2 py-0.5 text-[0.65rem] font-semibold uppercase tracking-[0.1em] text-teal-dark">
                                    {{ student.status_label }}
                                </span>
                            </div>
                            <p class="mt-1 truncate text-xs text-navy-muted" :title="student.email">{{ student.email }}</p>
                            <dl class="mt-3 space-y-1 text-xs">
                                <div class="flex justify-between gap-2">
                                    <dt class="text-navy-muted">{{ t('applicants.id_passport') }}</dt>
                                    <dd class="font-mono text-xs font-medium tracking-tight text-navy">
                                        {{ student.id_passport || '—' }}
                                    </dd>
                                </div>
                                <div class="flex justify-between gap-2">
                                    <dt class="text-navy-muted">{{ t('admin.courses.enrolled.batch') }}</dt>
                                    <dd class="font-medium text-navy">{{ student.batch || '—' }}</dd>
                                </div>
                                <div class="flex justify-between gap-2">
                                    <dt class="text-navy-muted">{{ t('admin.courses.enrolled.certificate') }}</dt>
                                    <dd class="font-mono font-medium text-navy">{{ student.certificate_serial || '—' }}</dd>
                                </div>
                                <div v-if="student.certificate_serial" class="flex justify-between gap-2">
                                    <dt class="text-navy-muted">{{ t('admin.certificates.publish.status') }}</dt>
                                    <dd class="font-medium text-navy">
                                        {{
                                            student.certificate_published
                                                ? t('admin.certificates.publish.published')
                                                : t('admin.certificates.publish.draft')
                                        }}
                                    </dd>
                                </div>
                            </dl>
                        </article>
                    </div>
                </div>
            </section>
        </div>
    </PortalLayout>
</template>
