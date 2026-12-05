<script setup>
import PortalLayout from '@/Layouts/PortalLayout.vue';
import CertificateSheet from '@/Components/CertificateSheet.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import { useAdminLinks } from '@/Composables/useAdminLinks';
import { useCertificatePdf } from '@/Composables/useCertificatePdf';
import { useLang } from '@/Composables/useLang';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    batches: Array,
    courses: Array,
    designs: Array,
    maxDesignSize: String,
    selectedBatchId: Number,
    selectedDesignId: Number,
    certificates: Array,
});

const NO_COURSE = 0;

const page = usePage();
const { links } = useAdminLinks();
const { saving, savePdf } = useCertificatePdf();
const { t, isRtl } = useLang();

const fieldClass = 'mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-navy focus:ring-navy';

const fileInput = ref(null);
const uploadForm = useForm({ name: '', file: null });

const uploadDesign = () => {
    uploadForm.post(route('admin.certificates.designs.store'), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            uploadForm.reset();

            if (fileInput.value) {
                fileInput.value.value = '';
            }
        },
    });
};

const removeDesign = (design) => {
    if (window.confirm(t('certificates.creatifex.confirm_delete'))) {
        router.delete(route('admin.certificates.designs.destroy', design.id), { preserveScroll: true });
    }
};

const firstBatch = props.batches.find((batch) => batch.id === props.selectedBatchId) ?? props.batches[0];

const form = useForm({
    design_id: props.selectedDesignId ?? '',
    batch_id: firstBatch?.id ?? '',
});

const courseId = ref(
    firstBatch
        ? (firstBatch.course_ids?.length ? firstBatch.course_ids[0] : (firstBatch.course_id ?? NO_COURSE))
        : '',
);

const courseOptions = computed(() => {
    const options = props.courses.map((course) => ({ id: course.id, title: course.title }));

    if (props.batches.some((batch) => !(batch.course_ids?.length || batch.course_id))) {
        options.push({ id: NO_COURSE, title: t('certificates.creatifex.no_course') });
    }

    return options;
});

const batchesOfCourse = computed(() =>
    props.batches.filter((batch) => {
        const ids = batch.course_ids?.length ? batch.course_ids.map(Number) : [batch.course_id ?? NO_COURSE];

        return ids.includes(Number(courseId.value));
    }),
);

const selectedBatch = computed(() => props.batches.find((batch) => batch.id === Number(form.batch_id)));

const pickBatch = () => {
    if (form.batch_id === '') {
        return;
    }

    router.get(
        route('admin.certificates.index'),
        { batch: form.batch_id },
        {
            preserveState: true,
            replace: true,
            onSuccess: () => {
                form.design_id = props.selectedDesignId ?? form.design_id;
            },
        },
    );
};

const pickCourse = () => {
    form.batch_id = batchesOfCourse.value[0]?.id ?? '';
    pickBatch();
};

const generate = () => {
    form.post(route('admin.certificates.generate'), { preserveScroll: true });
};

const openPrintView = () => {
    window.open(route('admin.certificates.print', { batch: props.selectedBatchId }), '_blank');
};
</script>

<template>
    <Head title="Certificates · Admin" />

    <PortalLayout portal="admin" :title="t('portal.admin')" :links="links">
        <template #header>
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-gold-muted rtl:tracking-normal">
                    {{ t('certificates.title') }}
                </p>
                <h2 class="mt-1 font-display text-3xl font-semibold text-navy">{{ t('certificates.title') }}</h2>
            </div>
        </template>

        <div class="space-y-6 px-4 py-8 sm:px-6 lg:px-8">
            <div v-if="page.props.flash?.success" class="max-w-3xl border border-teal/30 bg-teal-mist px-4 py-3 text-sm text-teal-dark">
                {{ page.props.flash.success }}
            </div>

            <section class="max-w-4xl border border-navy/10 bg-white p-6">
                <h3 class="font-display text-xl font-semibold text-navy">{{ t('certificates.creatifex.title') }}</h3>
                <p class="mt-1 text-sm text-gray-600">{{ t('certificates.creatifex.intro') }}</p>

                <form class="mt-5 grid gap-4 sm:grid-cols-2" @submit.prevent="uploadDesign">
                    <div>
                        <InputLabel for="design_name" :value="t('certificates.creatifex.name')" />
                        <input id="design_name" v-model="uploadForm.name" type="text" maxlength="120" :class="fieldClass" />
                        <InputError class="mt-2" :message="uploadForm.errors.name" />
                    </div>

                    <div>
                        <InputLabel for="design_file" :value="t('certificates.creatifex.file')" />
                        <input
                            id="design_file"
                            ref="fileInput"
                            type="file"
                            accept="application/pdf,.pdf"
                            class="mt-1 block w-full text-sm text-gray-700 file:me-3 file:rounded-sm file:border-0 file:bg-navy file:px-4 file:py-2 file:text-xs file:font-semibold file:uppercase file:tracking-[0.16em] file:text-ivory"
                            required
                            @input="uploadForm.file = $event.target.files[0]"
                        />
                        <p class="mt-1 text-xs text-gray-500">{{ t('certificates.creatifex.hint', { size: maxDesignSize }) }}</p>
                        <InputError class="mt-2" :message="uploadForm.errors.file" />
                    </div>

                    <div class="sm:col-span-2">
                        <PrimaryButton :disabled="uploadForm.processing || !uploadForm.file">
                            {{ uploadForm.processing ? t('certificates.creatifex.uploading') : t('certificates.creatifex.upload') }}
                        </PrimaryButton>
                    </div>
                </form>

                <ul class="mt-6 divide-y divide-navy/10">
                    <li
                        v-for="design in designs"
                        :key="design.id"
                        class="flex flex-wrap items-start justify-between gap-3 py-3"
                    >
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold text-navy">{{ design.name }}</p>
                            <p class="text-xs text-gray-500">{{ design.original_name }} · {{ design.size_label }} · {{ design.uploaded_at }}</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 text-sm" :class="isRtl ? 'justify-end text-right' : 'justify-start text-left'">
                            <a
                                :href="design.url"
                                target="_blank"
                                rel="noopener"
                                class="inline-flex h-8 items-center rounded-md border border-teal/40 bg-teal/10 px-3 text-xs font-semibold uppercase tracking-[0.12em] text-teal transition hover:border-teal hover:bg-teal/20"
                            >
                                {{ t('certificates.creatifex.view') }}
                            </a>
                            <Link
                                :href="route('admin.certificates.designs.edit', design.id)"
                                class="inline-flex h-8 items-center rounded-md border border-navy/20 bg-navy/5 px-3 text-xs font-semibold uppercase tracking-[0.12em] text-navy transition hover:border-navy/35 hover:bg-navy/10"
                            >
                                {{ t('certificates.creatifex.position_qr') }}
                            </Link>
                            <button
                                type="button"
                                class="inline-flex h-8 items-center rounded-md border border-red-500/35 bg-red-500/10 px-3 text-xs font-semibold uppercase tracking-[0.12em] text-red-600 transition hover:border-red-500/50 hover:bg-red-500/20"
                                @click="removeDesign(design)"
                            >
                                {{ t('certificates.creatifex.delete') }}
                            </button>
                        </div>
                    </li>
                </ul>
                <p v-if="!designs.length" class="mt-6 border-t border-navy/10 pt-4 text-sm text-gray-500">
                    {{ t('certificates.creatifex.empty') }}
                </p>
            </section>

            <form class="max-w-4xl space-y-4 border border-navy/10 bg-white p-6" @submit.prevent="generate">
                <div>
                    <h3 class="font-display text-xl font-semibold text-navy">{{ t('certificates.creatifex.generate_title') }}</h3>
                    <p class="mt-1 text-sm text-gray-600">{{ t('certificates.creatifex.generate_hint') }}</p>
                </div>

                <div class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <InputLabel for="design_id" :value="t('certificates.creatifex.design')" />
                        <select id="design_id" v-model="form.design_id" :class="fieldClass">
                            <option value="">{{ t('certificates.creatifex.default_design') }}</option>
                            <option v-for="design in designs" :key="design.id" :value="design.id">{{ design.name }}</option>
                        </select>
                        <InputError class="mt-2" :message="form.errors.design_id" />
                    </div>

                    <div>
                        <InputLabel for="course_id" :value="t('certificates.creatifex.course')" />
                        <select id="course_id" v-model="courseId" :class="fieldClass" @change="pickCourse">
                            <option v-for="course in courseOptions" :key="course.id" :value="course.id">{{ course.title }}</option>
                        </select>
                    </div>

                    <div>
                        <InputLabel for="batch_id" :value="t('certificates.creatifex.batch')" />
                        <select id="batch_id" v-model="form.batch_id" :class="fieldClass" @change="pickBatch">
                            <option v-for="batch in batchesOfCourse" :key="batch.id" :value="batch.id">
                                {{ batch.name }} · {{ t('certificates.creatifex.students', { count: batch.students }) }}
                            </option>
                        </select>
                        <InputError class="mt-2" :message="form.errors.batch_id" />
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <PrimaryButton :disabled="form.processing || !selectedBatch || selectedBatch.students === 0">
                        {{ t('certificates.creatifex.generate') }}
                    </PrimaryButton>

                    <template v-if="certificates.length">
                        <button
                            type="button"
                            class="rounded-sm border border-navy/20 px-4 py-2 text-xs font-semibold uppercase tracking-[0.16em] text-navy"
                            @click="openPrintView"
                        >
                            {{ t('certificates.print') }}
                        </button>
                        <button
                            type="button"
                            class="rounded-sm border border-navy/20 px-4 py-2 text-xs font-semibold uppercase tracking-[0.16em] text-navy disabled:opacity-50"
                            :disabled="saving"
                            @click="savePdf(certificates)"
                        >
                            {{ saving ? t('certificates.preparing_pdf') : t('certificates.save_pdf') }}
                        </button>
                    </template>
                </div>
            </form>

            <p v-if="selectedBatch && selectedBatch.students === 0" class="text-sm text-gray-500">
                {{ t('certificates.batch_empty') }}
            </p>

            <div v-if="certificates.length">
                <p class="text-sm text-gray-600">{{ t('certificates.count', { count: certificates.length }) }}</p>

                <div class="mt-4 grid gap-6 lg:grid-cols-2 2xl:grid-cols-3">
                    <div v-for="certificate in certificates" :key="certificate.id" class="shadow-md ring-1 ring-navy/10">
                        <CertificateSheet
                            :name="certificate.name"
                            :serial="certificate.serial"
                            :course="certificate.course"
                            :verify-url="certificate.verify_url"
                            :design-url="certificate.design_url"
                            :qr="certificate.qr"
                            :elements="certificate.elements"
                            :name-position="certificate.name_position"
                            :course-position="certificate.course_position"
                        />
                    </div>
                </div>
            </div>
        </div>
    </PortalLayout>
</template>
