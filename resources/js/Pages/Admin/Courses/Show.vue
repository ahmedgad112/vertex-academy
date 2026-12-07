<script setup>
import AppButton from '@/Components/AppButton.vue';
import CertificateSheet from '@/Components/CertificateSheet.vue';
import InputError from '@/Components/InputError.vue';
import Modal from '@/Components/Modal.vue';
import PortalLayout from '@/Layouts/PortalLayout.vue';
import { useAdminLinks } from '@/Composables/useAdminLinks';
import { useLang } from '@/Composables/useLang';
import AddWeekDialog from './Partials/AddWeekDialog.vue';
import WeekFolder from './Partials/WeekFolder.vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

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

const generateOneForm = useForm({
    user_id: null,
});

const serialForm = useForm({
    user_id: null,
    serial: '',
});

const serialDrafts = ref({});
const savingSerialUserId = ref(null);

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

const graduatesForm = useForm({
    user_ids: [],
    show_on_graduates: true,
});

const generatingUserId = ref(null);

const { t } = useLang();

const showAddWeek = ref(false);
const enrollOpen = ref(false);
const studentsOpen = ref(true);
const previewCertificate = ref(null);
const studentPendingRemoval = ref(null);
const selectedUserIds = ref([]);
const enrolledSearch = ref('');

const unenrollForm = useForm({});

const certificateByUserId = (userId) =>
    props.courseCertificates.find((certificate) => certificate.user_id === userId) || null;

watch(
    () => props.students,
    (students) => {
        const next = {};

        students.forEach((student) => {
            next[student.id] = student.certificate_serial || '';
        });

        serialDrafts.value = next;
    },
    { immediate: true, deep: true },
);

const publishedCount = computed(
    () => props.courseCertificates.filter((certificate) => certificate.published).length,
);

const draftCount = computed(
    () => props.courseCertificates.filter((certificate) => !certificate.published).length,
);

const visibleOnGraduatesCount = computed(
    () =>
        props.courseCertificates.filter(
            (certificate) => certificate.published && certificate.show_on_graduates,
        ).length,
);

const hiddenFromGraduatesCount = computed(
    () =>
        props.courseCertificates.filter(
            (certificate) => certificate.published && !certificate.show_on_graduates,
        ).length,
);

const certificateStats = computed(() => [
    {
        key: 'enrolled',
        label: t('admin.certificates.stats.enrolled'),
        value: props.students.length,
    },
    {
        key: 'issued',
        label: t('admin.certificates.stats.issued'),
        value: props.courseCertificates.length,
    },
    {
        key: 'published',
        label: t('admin.certificates.stats.published'),
        value: publishedCount.value,
    },
    {
        key: 'draft',
        label: t('admin.certificates.stats.draft'),
        value: draftCount.value,
    },
    {
        key: 'visible',
        label: t('admin.certificates.stats.visible_graduates'),
        value: visibleOnGraduatesCount.value,
    },
    {
        key: 'hidden',
        label: t('admin.certificates.stats.hidden_graduates'),
        value: hiddenFromGraduatesCount.value,
    },
]);

const filteredStudents = computed(() => {
    const query = enrolledSearch.value.trim().toLowerCase();

    if (!query) {
        return props.students;
    }

    return props.students.filter((student) => {
        const fields = [
            student.name,
            student.email,
            student.id_passport,
            student.certificate_serial,
            String(student.id),
        ];

        return fields.some((field) => String(field || '').toLowerCase().includes(query));
    });
});

const studentsWithCertificates = computed(() =>
    filteredStudents.value.filter((student) => certificateByUserId(student.id)),
);

const allEnrolledWithCertificatesSelected = computed(
    () =>
        studentsWithCertificates.value.length > 0 &&
        studentsWithCertificates.value.every((student) => selectedUserIds.value.includes(student.id)),
);

const clearEnrolledSearch = () => {
    enrolledSearch.value = '';
};

const selectionBusy = computed(
    () =>
        publishForm.processing ||
        unpublishForm.processing ||
        graduatesForm.processing ||
        generateOneForm.processing,
);

const generate = () => {
    form.post(route('admin.courses.certificates.generate', props.course.id), {
        preserveScroll: true,
    });
};

const generateOne = (student) => {
    if (!student?.id || certificateByUserId(student.id) || generateOneForm.processing) {
        return;
    }

    generatingUserId.value = student.id;
    generateOneForm.user_id = student.id;
    generateOneForm.post(route('admin.courses.certificates.generate-one', props.course.id), {
        preserveScroll: true,
        onFinish: () => {
            generatingUserId.value = null;
        },
    });
};

const saveSerial = (student) => {
    if (!student?.id || !props.can?.generateCertificates || serialForm.processing) {
        return;
    }

    const serial = (serialDrafts.value[student.id] || '').trim();

    if (!serial) {
        return;
    }

    savingSerialUserId.value = student.id;
    serialForm.user_id = student.id;
    serialForm.serial = serial;
    serialForm.patch(route('admin.courses.certificates.serial', props.course.id), {
        preserveScroll: true,
        onFinish: () => {
            savingSerialUserId.value = null;
        },
    });
};

const serialDirty = (student) => {
    const draft = (serialDrafts.value[student.id] || '').trim();
    const saved = (student.certificate_serial || '').trim();

    return draft !== '' && draft !== saved;
};

const openCertificatePreview = (certificate) => {
    if (!certificate) {
        return;
    }

    previewCertificate.value = certificate;
};

const closeCertificatePreview = () => {
    previewCertificate.value = null;
};

const clearSelection = () => {
    selectedUserIds.value = [];
};

const toggleUser = (userId) => {
    if (selectedUserIds.value.includes(userId)) {
        selectedUserIds.value = selectedUserIds.value.filter((id) => id !== userId);
        return;
    }

    selectedUserIds.value = [...selectedUserIds.value, userId];
};

const toggleEnrolledSelectAll = () => {
    if (allEnrolledWithCertificatesSelected.value) {
        clearSelection();
        return;
    }

    selectedUserIds.value = studentsWithCertificates.value.map((student) => student.id);
};

const resetPublishForms = () => {
    publishForm.reset();
    publishForm.user_ids = [];
    unpublishForm.reset();
    unpublishForm.user_ids = [];
};

const publishCertificates = (userIds, { clear = false } = {}) => {
    if (!userIds.length || selectionBusy.value) {
        return;
    }

    publishForm.user_ids = [...userIds];
    publishForm.post(route('admin.courses.certificates.publish', props.course.id), {
        preserveScroll: true,
        onSuccess: () => {
            resetPublishForms();
            if (clear) {
                clearSelection();
            }
        },
    });
};

const unpublishCertificates = (userIds, { clear = false } = {}) => {
    if (!userIds.length || selectionBusy.value) {
        return;
    }

    unpublishForm.user_ids = [...userIds];
    unpublishForm.post(route('admin.courses.certificates.unpublish', props.course.id), {
        preserveScroll: true,
        onSuccess: () => {
            resetPublishForms();
            if (clear) {
                clearSelection();
            }
        },
    });
};

const togglePublishCertificate = (certificate) => {
    if (!certificate || selectionBusy.value) {
        return;
    }

    if (certificate.published) {
        unpublishCertificates([certificate.user_id]);
        return;
    }

    publishCertificates([certificate.user_id]);
};

const publishSelected = () => publishCertificates(selectedUserIds.value, { clear: true });

const unpublishSelected = () => unpublishCertificates(selectedUserIds.value, { clear: true });

const setSelectedGraduatesVisibility = (showOnGraduates) => {
    if (!selectedUserIds.value.length || graduatesForm.processing) {
        return;
    }

    graduatesForm.user_ids = [...selectedUserIds.value];
    graduatesForm.show_on_graduates = showOnGraduates;
    graduatesForm.post(route('admin.courses.certificates.graduates', props.course.id), {
        preserveScroll: true,
        onSuccess: () => {
            graduatesForm.reset();
            graduatesForm.user_ids = [];
            graduatesForm.show_on_graduates = true;
            clearSelection();
        },
    });
};

const showSelectedOnGraduates = () => setSelectedGraduatesVisibility(true);

const hideSelectedOnGraduates = () => setSelectedGraduatesVisibility(false);

const toggleGraduatesVisibility = (certificate) => {
    if (!certificate) {
        return;
    }

    setGraduatesVisibility(certificate, !certificate.show_on_graduates);
};

const setGraduatesVisibility = (certificate, showOnGraduates) => {
    if (!certificate?.published) {
        return;
    }

    router.post(
        route('admin.courses.certificates.graduates', props.course.id),
        {
            user_ids: [certificate.user_id],
            show_on_graduates: showOnGraduates,
        },
        { preserveScroll: true },
    );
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

const openUnenrollConfirm = (student) => {
    if (!student?.id || unenrollForm.processing) {
        return;
    }

    studentPendingRemoval.value = student;
};

const closeUnenrollConfirm = () => {
    if (unenrollForm.processing) {
        return;
    }

    studentPendingRemoval.value = null;
};

const confirmUnenroll = () => {
    if (!studentPendingRemoval.value?.id || unenrollForm.processing) {
        return;
    }

    unenrollForm.delete(
        route('admin.courses.unenroll', {
            course: props.course.id,
            user: studentPendingRemoval.value.id,
        }),
        {
            preserveScroll: true,
            onSuccess: () => {
                studentPendingRemoval.value = null;
                clearSelection();
            },
        },
    );
};

const issuedCount = computed(() => props.students.filter((student) => student.certificate_serial).length);

const details = computed(() => [
    { label: t('admin.courses.type'), value: props.course.type_label },
    { label: t('admin.courses.status'), value: props.course.status_label },
    { label: t('admin.courses.price'), value: props.course.price_label },
    {
        label: t('admin.courses.duration'),
        value: props.course.duration_hours
            ? t('admin.courses.hours', { count: props.course.duration_hours })
            : '—',
    },
    { label: t('admin.courses.starts_at'), value: props.course.starts_at || '—' },
    { label: t('admin.courses.ends_at'), value: props.course.ends_at || '—' },
    { label: t('admin.courses.seats'), value: props.course.capacity ?? t('admin.courses.unlimited') },
    { label: t('admin.courses.instructor'), value: props.course.instructor?.name || '—' },
]);
</script>

<template>
    <Head :title="`${course.title} · ${t('portal.admin')}`" />

    <PortalLayout portal="admin" :title="t('portal.admin')" :links="links">
        <template #header>
            <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div class="min-w-0">
                    <AppButton :href="route('admin.courses.index')" variant="outline" size="sm">
                        {{ t('admin.courses.back') }}
                    </AppButton>
                    <h2 class="mt-3 font-display text-3xl font-semibold tracking-tight text-navy sm:text-4xl">{{ course.title }}</h2>
                </div>
                <AppButton :href="route('admin.courses.edit', course.id)" variant="outline" size="sm" class="shrink-0">{{ t('admin.courses.edit') }}</AppButton>
            </div>
        </template>

        <div class="space-y-5 px-4 py-8 sm:px-6 lg:px-8">
            <div
                v-if="page.props.flash?.success"
                class="rounded-xl border border-teal/30 bg-teal-mist px-4 py-3 text-sm text-teal-dark"
            >
                {{ page.props.flash.success }}
            </div>

            <!-- Course hero details -->
            <section class="vx-card overflow-hidden">
                <div class="border-b border-navy/8 bg-gradient-to-br from-ivory via-white to-teal-mist/40 px-6 py-6 sm:px-8">
                    <p v-if="course.summary" class="max-w-3xl whitespace-pre-line text-sm leading-relaxed text-navy-muted">{{ course.summary }}</p>
                </div>

                <dl class="grid gap-px bg-navy/5 sm:grid-cols-2 lg:grid-cols-4">
                    <div v-for="detail in details" :key="detail.label" class="bg-white px-6 py-5">
                        <dt class="text-xs font-semibold uppercase tracking-[0.12em] text-gold-muted">{{ detail.label }}</dt>
                        <dd class="mt-2 font-semibold text-navy">{{ detail.value }}</dd>
                    </div>
                </dl>
            </section>

            <!-- Certificates section -->
            <section v-if="can.generateCertificates" class="vx-card overflow-hidden">
                <div class="flex flex-wrap items-center justify-between gap-4 border-b border-navy/8 px-5 py-5 sm:px-6">
                    <div class="min-w-0">
                        <h3 class="font-display text-xl font-semibold text-navy">{{ t('admin.certificates.section_title') }}</h3>
                        <p class="mt-1 text-sm text-navy-muted">
                            {{ t('admin.certificates.section_lead', { issued: issuedCount, published: publishedCount, students: students.length }) }}
                        </p>
                        <ul v-if="batches.length" class="mt-2 space-y-1 text-sm text-navy-muted">
                            <li v-for="batch in batches" :key="batch.id">
                                {{ batch.name }} · {{ t('admin.courses.learners_label', { count: batch.students }) }} ·
                                {{ t('admin.certificates.batch_counts', { total: batch.certificates, published: batch.published_certificates }) }}
                                <AppButton
                                    v-if="batch.certificates"
                                    :href="route('admin.certificates.index', { batch: batch.id })"
                                    variant="soft"
                                    size="sm"
                                    class="ms-2"
                                >
                                    {{ t('admin.certificates.view') }}
                                </AppButton>
                            </li>
                        </ul>
                        <p v-else class="mt-2 text-sm text-red-700">{{ t('admin.certificates.no_batch') }}</p>
                    </div>

                    <form @submit.prevent="generate">
                        <AppButton type="submit" :disabled="form.processing || !batches.length">
                            {{ t('admin.certificates.generate') }}
                        </AppButton>
                        <InputError class="mt-2" :message="page.props.errors?.certificates" />
                    </form>
                </div>

                <div class="grid gap-3 border-t border-navy/8 bg-ivory/40 p-5 sm:grid-cols-2 sm:p-6 lg:grid-cols-3 xl:grid-cols-6">
                    <article
                        v-for="stat in certificateStats"
                        :key="stat.key"
                        class="rounded-xl border border-navy/10 bg-white p-4 text-start shadow-sm"
                    >
                        <p class="text-xs font-semibold uppercase tracking-[0.12em] text-gold-muted rtl:tracking-normal">
                            {{ stat.label }}
                        </p>
                        <p class="mt-2 font-display text-3xl font-semibold text-navy" dir="ltr">
                            {{ stat.value }}
                        </p>
                    </article>
                </div>
            </section>

            <!-- Course content / weeks -->
            <section class="vx-card overflow-hidden">
                <div class="border-b border-navy/8 px-5 py-5 sm:px-6">
                    <h3 class="font-display text-xl font-semibold text-navy">{{ t('admin.courses.content') }}</h3>
                    <p class="mt-1 text-sm text-navy-muted">{{ t('admin.courses.content_lead') }}</p>
                </div>

                <div class="space-y-4 p-5 sm:p-6">
                    <AppButton
                        type="button"
                        variant="outline"
                        class="w-full"
                        @click="showAddWeek = true"
                    >
                        <span aria-hidden="true">+</span>
                        {{ t('instructor.content.add_week') }}
                    </AppButton>

                    <WeekFolder v-for="(week, index) in weeks" :key="week.id" :week="week" :index="index + 1" :max-upload="maxUpload" />

                    <p v-if="!weeks.length" class="rounded-xl bg-ivory/60 p-6 text-sm text-navy-muted">{{ t('instructor.content.empty') }}</p>
                </div>

                <AddWeekDialog
                    :show="showAddWeek"
                    :course-id="course.id"
                    :suggested-title="t('admin.courses.week_n', { n: weeks.length + 1 })"
                    @close="showAddWeek = false"
                />
            </section>

            <!-- Enroll learner -->
            <section class="vx-card overflow-hidden">
                <button
                    type="button"
                    class="flex w-full items-center gap-4 px-5 py-5 text-start transition hover:bg-ivory/80 sm:px-6"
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

                <div v-if="enrollOpen" class="space-y-4 border-t border-navy/8 px-5 py-5 sm:px-6">
                    <p v-if="!availableStudents.length" class="text-sm text-navy-muted">
                        {{ t('admin.courses.enroll.empty') }}
                    </p>

                    <form v-else class="flex flex-col gap-4 lg:flex-row lg:items-end" @submit.prevent="enrollStudent">
                        <div class="min-w-0 flex-1">
                            <label class="text-xs font-semibold uppercase tracking-[0.14em] text-gold-muted" for="enroll_user_id">
                                {{ t('admin.courses.enroll.learner') }}
                            </label>
                            <select
                                id="enroll_user_id"
                                v-model="enrollForm.user_id"
                                class="vx-input mt-2 py-2.5 text-sm"
                                required
                            >
                                <option disabled value="">{{ t('admin.courses.enroll.learner_ph') }}</option>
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
                                class="vx-input mt-2 py-2.5 text-sm"
                            >
                                <option value="">{{ t('admin.courses.enroll.batch_none') }}</option>
                                <option v-for="batch in batches" :key="batch.id" :value="batch.id">
                                    {{ batch.name }}
                                </option>
                            </select>
                            <InputError class="mt-1" :message="enrollForm.errors.batch_id || page.props.errors?.batch_id" />
                        </div>

                        <AppButton type="submit" :disabled="enrollForm.processing || !enrollForm.user_id">
                            {{ t('admin.courses.enroll.submit') }}
                        </AppButton>
                    </form>
                    <InputError :message="page.props.errors?.course" />
                </div>
            </section>

            <!-- Enrolled learners -->
            <section class="vx-card overflow-hidden">
                <button
                    type="button"
                    class="flex w-full items-center gap-4 px-5 py-5 text-start transition hover:bg-ivory/80 sm:px-6"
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

                <div v-if="studentsOpen" class="border-t border-navy/8 px-5 py-5 sm:px-6">
                    <p v-if="!students.length" class="text-sm text-navy-muted">
                        {{ t('admin.courses.enrolled.empty') }}
                    </p>

                    <template v-else>
                        <div class="mb-4">
                            <label class="relative block">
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
                                    v-model="enrolledSearch"
                                    type="search"
                                    class="vx-input py-2.5 pe-10 ps-10 text-sm"
                                    :placeholder="t('admin.courses.enrolled.search_ph')"
                                    :aria-label="t('admin.courses.enrolled.search_ph')"
                                />
                                <button
                                    v-if="enrolledSearch"
                                    type="button"
                                    class="absolute inset-y-0 end-0 flex items-center pe-3 text-navy-muted transition hover:text-navy"
                                    :aria-label="t('admin.courses.enrolled.search_clear')"
                                    @click="clearEnrolledSearch"
                                >
                                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                        <path
                                            d="M6 6l8 8M14 6l-8 8"
                                            stroke="currentColor"
                                            stroke-width="1.6"
                                            stroke-linecap="round"
                                        />
                                    </svg>
                                </button>
                            </label>
                            <p v-if="enrolledSearch.trim()" class="mt-2 text-xs text-navy-muted">
                                {{
                                    t('admin.courses.enrolled.search_results', {
                                        count: filteredStudents.length,
                                        total: students.length,
                                    })
                                }}
                            </p>
                        </div>

                        <p v-if="!filteredStudents.length" class="text-sm text-navy-muted">
                            {{ t('admin.courses.enrolled.search_empty') }}
                        </p>

                        <div
                            v-if="filteredStudents.length && studentsWithCertificates.length"
                            class="mb-4 flex flex-wrap items-center gap-3 rounded-xl border border-navy/10 bg-ivory/50 px-4 py-3"
                        >
                            <label class="inline-flex cursor-pointer items-center gap-2 text-sm font-semibold text-navy">
                                <input
                                    type="checkbox"
                                    class="rounded border-navy/30"
                                    :checked="allEnrolledWithCertificatesSelected"
                                    @change="toggleEnrolledSelectAll"
                                />
                                {{ t('admin.certificates.publish.select_all') }}
                            </label>
                            <AppButton
                                type="button"
                                size="sm"
                                :disabled="selectionBusy || !selectedUserIds.length"
                                @click="publishSelected"
                            >
                                {{ t('admin.certificates.publish.submit', { count: selectedUserIds.length }) }}
                            </AppButton>
                            <AppButton
                                type="button"
                                variant="danger"
                                size="sm"
                                :disabled="selectionBusy || !selectedUserIds.length"
                                @click="unpublishSelected"
                            >
                                {{ t('admin.certificates.unpublish.submit', { count: selectedUserIds.length }) }}
                            </AppButton>
                            <AppButton
                                type="button"
                                variant="soft"
                                size="sm"
                                :disabled="selectionBusy || !selectedUserIds.length"
                                @click="showSelectedOnGraduates"
                            >
                                {{ t('admin.certificates.graduates.show_selected', { count: selectedUserIds.length }) }}
                            </AppButton>
                            <AppButton
                                type="button"
                                variant="outline"
                                size="sm"
                                :disabled="selectionBusy || !selectedUserIds.length"
                                @click="hideSelectedOnGraduates"
                            >
                                {{ t('admin.certificates.graduates.hide_selected', { count: selectedUserIds.length }) }}
                            </AppButton>
                            <p class="text-xs text-navy-muted">
                                {{ t('admin.certificates.publish.selected_count', { count: selectedUserIds.length }) }}
                            </p>
                            <InputError
                                :message="
                                    publishForm.errors.user_ids ||
                                    unpublishForm.errors.user_ids ||
                                    graduatesForm.errors.user_ids ||
                                    page.props.errors?.user_ids
                                "
                            />
                        </div>

                        <div
                            v-if="filteredStudents.length"
                            class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4"
                        >
                            <article
                                v-for="student in filteredStudents"
                                :key="student.id"
                                class="vx-card vx-card-hover p-4 text-start"
                            >
                                <div class="flex items-start justify-between gap-2">
                                    <label
                                        v-if="certificateByUserId(student.id)"
                                        class="mt-0.5 inline-flex shrink-0 items-center"
                                    >
                                        <input
                                            type="checkbox"
                                            class="rounded border-navy/30"
                                            :checked="selectedUserIds.includes(student.id)"
                                            @change="toggleUser(student.id)"
                                        />
                                    </label>
                                    <h4 class="min-w-0 flex-1 break-words font-semibold text-navy">{{ student.name }}</h4>
                                    <span class="shrink-0 rounded-full bg-teal-mist px-2.5 py-1 text-[0.65rem] font-semibold uppercase tracking-[0.1em] text-teal-dark">
                                        {{ student.status_label }}
                                    </span>
                                </div>
                                <p class="mt-1 truncate text-xs text-navy-muted" :title="student.email">
                                    <span dir="ltr">{{ student.email }}</span>
                                </p>
                                <dl class="mt-3 space-y-1.5 text-xs">
                                    <div class="flex justify-between gap-2 text-start">
                                        <dt class="text-navy-muted">{{ t('applicants.id_passport') }}</dt>
                                        <dd class="font-mono font-medium tracking-tight text-navy">
                                            <span dir="ltr">{{ student.id_passport || '—' }}</span>
                                        </dd>
                                    </div>
                                    <div class="flex justify-between gap-2 text-start">
                                        <dt class="text-navy-muted">{{ t('admin.courses.enrolled.batch') }}</dt>
                                        <dd class="font-medium text-navy">{{ student.batch || '—' }}</dd>
                                    </div>
                                    <div v-if="can.generateCertificates" class="space-y-1.5 text-start">
                                        <label
                                            class="block text-navy-muted"
                                            :for="`certificate-serial-${student.id}`"
                                        >
                                            {{ t('admin.certificates.serial.label') }}
                                        </label>
                                        <div class="flex flex-wrap items-center gap-2">
                                            <input
                                                :id="`certificate-serial-${student.id}`"
                                                v-model="serialDrafts[student.id]"
                                                type="text"
                                                dir="ltr"
                                                maxlength="120"
                                                class="min-w-0 flex-1 rounded-lg border border-navy/15 bg-white px-2.5 py-1.5 font-mono text-xs text-navy shadow-sm focus:border-teal focus:outline-none focus:ring-2 focus:ring-teal/20"
                                                :placeholder="t('admin.certificates.serial.placeholder')"
                                                @keydown.enter.prevent="saveSerial(student)"
                                            />
                                            <AppButton
                                                type="button"
                                                size="sm"
                                                variant="soft"
                                                :disabled="
                                                    serialForm.processing ||
                                                    !serialDirty(student)
                                                "
                                                @click="saveSerial(student)"
                                            >
                                                {{
                                                    savingSerialUserId === student.id
                                                        ? t('admin.certificates.serial.saving')
                                                        : t('admin.certificates.serial.save')
                                                }}
                                            </AppButton>
                                        </div>
                                        <InputError
                                            v-if="savingSerialUserId === student.id"
                                            :message="
                                                serialForm.errors.serial ||
                                                serialForm.errors.user_id ||
                                                page.props.errors?.serial ||
                                                page.props.errors?.user_id
                                            "
                                        />
                                    </div>
                                    <div v-else class="flex justify-between gap-2 text-start">
                                        <dt class="text-navy-muted">{{ t('admin.courses.enrolled.certificate') }}</dt>
                                        <dd class="font-mono font-medium text-navy">
                                            <span dir="ltr">{{ student.certificate_serial || '—' }}</span>
                                        </dd>
                                    </div>
                                    <div v-if="student.certificate_serial" class="flex justify-between gap-2 text-start">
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
                                <div
                                    class="mt-4 flex flex-wrap items-center gap-2 border-t border-navy/8 pt-3"
                                >
                                    <template v-if="certificateByUserId(student.id)">
                                        <AppButton
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            @click="openCertificatePreview(certificateByUserId(student.id))"
                                        >
                                            {{ t('admin.certificates.view') }}
                                        </AppButton>
                                        <AppButton
                                            type="button"
                                            size="sm"
                                            :variant="student.certificate_published ? 'outline' : 'solid'"
                                            :disabled="selectionBusy"
                                            @click="togglePublishCertificate(certificateByUserId(student.id))"
                                        >
                                            {{
                                                student.certificate_published
                                                    ? t('admin.certificates.unpublish.one')
                                                    : t('admin.certificates.publish.one')
                                            }}
                                        </AppButton>
                                        <AppButton
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            :disabled="!student.certificate_published"
                                            @click="toggleGraduatesVisibility(certificateByUserId(student.id))"
                                        >
                                            {{
                                                certificateByUserId(student.id)?.show_on_graduates
                                                    ? t('admin.certificates.graduates.hide')
                                                    : t('admin.certificates.graduates.show')
                                            }}
                                        </AppButton>
                                    </template>
                                    <AppButton
                                        v-else-if="can.generateCertificates"
                                        type="button"
                                        size="sm"
                                        :disabled="generateOneForm.processing"
                                        @click="generateOne(student)"
                                    >
                                        {{
                                            generatingUserId === student.id
                                                ? t('admin.certificates.generate_one.working')
                                                : t('admin.certificates.generate_one')
                                        }}
                                    </AppButton>
                                    <AppButton
                                        type="button"
                                        variant="danger"
                                        size="sm"
                                        :disabled="unenrollForm.processing"
                                        @click="openUnenrollConfirm(student)"
                                    >
                                        {{ t('admin.courses.unenroll.action') }}
                                    </AppButton>
                                    <InputError
                                        v-if="generatingUserId === student.id"
                                        :message="generateOneForm.errors.user_id || page.props.errors?.user_id"
                                    />
                                </div>
                            </article>
                        </div>
                    </template>
                </div>
            </section>
        </div>

        <Modal :show="!!studentPendingRemoval" max-width="lg" @close="closeUnenrollConfirm">
            <div class="space-y-4 p-5 sm:p-6">
                <div class="min-w-0">
                    <h2 class="font-display text-xl font-semibold text-navy">
                        {{
                            t('admin.courses.unenroll.title', {
                                name: studentPendingRemoval?.name || '',
                            })
                        }}
                    </h2>
                    <p class="mt-2 text-sm text-navy-muted">
                        {{ t('admin.courses.unenroll.lead') }}
                    </p>
                </div>
                <InputError :message="unenrollForm.errors.user_id || page.props.errors?.user_id" />
                <div class="flex flex-wrap justify-end gap-2">
                    <AppButton
                        type="button"
                        variant="outline"
                        size="sm"
                        :disabled="unenrollForm.processing"
                        @click="closeUnenrollConfirm"
                    >
                        {{ t('admin.courses.unenroll.cancel') }}
                    </AppButton>
                    <AppButton
                        type="button"
                        variant="danger"
                        size="sm"
                        :disabled="unenrollForm.processing"
                        @click="confirmUnenroll"
                    >
                        {{ t('admin.courses.unenroll.confirm') }}
                    </AppButton>
                </div>
            </div>
        </Modal>

        <Modal :show="!!previewCertificate" max-width="5xl" @close="closeCertificatePreview">
            <div class="space-y-4 p-5 sm:p-6">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h2 class="font-display text-xl font-semibold text-navy">
                            {{ t('admin.certificates.preview_title') }}
                        </h2>
                        <p v-if="previewCertificate" class="mt-1 text-sm text-navy-muted">
                            {{ previewCertificate.name }}
                            <span v-if="previewCertificate.serial"> · <span class="font-mono" dir="ltr">{{ previewCertificate.serial }}</span></span>
                        </p>
                    </div>
                    <AppButton type="button" variant="outline" size="sm" @click="closeCertificatePreview">
                        {{ t('admin.courses.cancel') }}
                    </AppButton>
                </div>

                <div v-if="previewCertificate" class="overflow-hidden rounded-xl shadow-md ring-1 ring-navy/10">
                    <CertificateSheet
                        :name="previewCertificate.name || ''"
                        :serial="previewCertificate.serial || ''"
                        :course="previewCertificate.course || course.title"
                        :verify-url="previewCertificate.verify_url || ''"
                        :design-url="previewCertificate.design_url"
                        :qr="previewCertificate.qr"
                        :elements="previewCertificate.elements"
                        :name-position="previewCertificate.name_position"
                        :course-position="previewCertificate.course_position"
                        :serial-position="previewCertificate.serial_position"
                    />
                </div>

            </div>
        </Modal>
    </PortalLayout>
</template>
