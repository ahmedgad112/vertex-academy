<script setup>
import { askConfirm } from '@/Composables/useConfirm';
import AppButton from '@/Components/AppButton.vue';
import PortalLayout from '@/Layouts/PortalLayout.vue';
import CertificateSheet from '@/Components/CertificateSheet.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import { useAdminLinks } from '@/Composables/useAdminLinks';
import { useCertificatePdf } from '@/Composables/useCertificatePdf';
import { useLang } from '@/Composables/useLang';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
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

const fieldClass =
    'mt-1 block w-full rounded-xl border-navy/10 bg-ivory/70 py-2.5 px-3.5 text-sm text-navy placeholder:text-navy-muted/80 shadow-sm transition focus:border-teal/40 focus:bg-white focus:ring-2 focus:ring-teal/20';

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

const removeDesign = async (design) => {
    if (await askConfirm(t('certificates.creatifex.confirm_delete'))) {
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
    <Head :title="t('certificates.head')" />

    <PortalLayout portal="admin" :title="t('portal.admin')" :links="links">
        <template #header>
            <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div class="min-w-0">
                    <p class="text-xs font-semibold uppercase tracking-[0.2em] text-gold-muted rtl:tracking-normal">
                        {{ t('certificates.title') }}
                    </p>
                    <h2 class="mt-1 font-display text-3xl font-semibold tracking-tight text-navy sm:text-4xl">
                        {{ t('certificates.title') }}
                    </h2>
                </div>
            </div>
        </template>

        <div class="space-y-5 px-4 py-8 sm:px-6 lg:px-8">
            <div
                v-if="page.props.flash?.success"
                class="rounded-xl border border-teal/30 bg-teal-mist px-4 py-3 text-sm text-teal-dark"
            >
                {{ page.props.flash.success }}
            </div>

            <!-- Design library section -->
            <section class="vx-card overflow-hidden">
                <div class="border-b border-navy/8 px-5 py-5 sm:px-6">
                    <h3 class="font-display text-xl font-semibold text-navy">{{ t('certificates.creatifex.title') }}</h3>
                    <p class="mt-1 text-sm leading-relaxed text-navy-muted">{{ t('certificates.creatifex.intro') }}</p>
                </div>

                <div class="p-5 sm:p-6">
                    <form class="grid gap-4 sm:grid-cols-2" @submit.prevent="uploadDesign">
                        <div>
                            <InputLabel for="design_name" :value="t('certificates.creatifex.name')" />
                            <input
                                id="design_name"
                                v-model="uploadForm.name"
                                type="text"
                                maxlength="120"
                                :class="fieldClass"
                            />
                            <InputError class="mt-2" :message="uploadForm.errors.name" />
                        </div>

                        <div>
                            <InputLabel for="design_file" :value="t('certificates.creatifex.file')" />
                            <input
                                id="design_file"
                                ref="fileInput"
                                type="file"
                                accept="application/pdf,.pdf"
                                class="mt-1 block w-full text-sm text-navy-muted file:me-3 file:rounded-lg file:border-0 file:bg-navy file:px-4 file:py-2 file:text-xs file:font-semibold file:uppercase file:tracking-[0.16em] file:text-ivory"
                                required
                                @input="uploadForm.file = $event.target.files[0]"
                            />
                            <p class="mt-1 text-xs text-navy-muted">
                                {{ t('certificates.creatifex.hint', { size: maxDesignSize }) }}
                            </p>
                            <InputError class="mt-2" :message="uploadForm.errors.file" />
                        </div>

                        <div class="sm:col-span-2">
                            <AppButton type="submit" :disabled="uploadForm.processing || !uploadForm.file">
                                {{ uploadForm.processing ? t('certificates.creatifex.uploading') : t('certificates.creatifex.upload') }}
                            </AppButton>
                        </div>
                    </form>

                    <ul v-if="designs.length" class="mt-6 divide-y divide-navy/8">
                        <li
                            v-for="design in designs"
                            :key="design.id"
                            class="flex flex-wrap items-start justify-between gap-3 py-4"
                        >
                            <div class="min-w-0 flex-1">
                                <p class="truncate font-medium text-navy">{{ design.name }}</p>
                                <p class="mt-0.5 text-xs text-navy-muted">
                                    <span dir="ltr">{{ design.original_name }}</span>
                                    · {{ design.size_label }}
                                    · <span dir="ltr">{{ design.uploaded_at }}</span>
                                </p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <AppButton :href="design.url" as="a" variant="soft" size="sm" target="_blank" rel="noopener">
                                    {{ t('certificates.creatifex.view') }}
                                </AppButton>
                                <AppButton :href="route('admin.certificates.designs.edit', design.id)" variant="soft" size="sm">
                                    {{ t('certificates.creatifex.position_qr') }}
                                </AppButton>
                                <AppButton variant="danger" size="sm" @click="removeDesign(design)">
                                    {{ t('certificates.creatifex.delete') }}
                                </AppButton>
                            </div>
                        </li>
                    </ul>
                    <p v-else class="mt-6 border-t border-navy/8 pt-4 text-sm text-navy-muted">
                        {{ t('certificates.creatifex.empty') }}
                    </p>
                </div>
            </section>

            <!-- Generate section -->
            <section class="vx-card overflow-hidden">
                <div class="border-b border-navy/8 px-5 py-5 sm:px-6">
                    <h3 class="font-display text-xl font-semibold text-navy">{{ t('certificates.creatifex.generate_title') }}</h3>
                    <p class="mt-1 text-sm leading-relaxed text-navy-muted">{{ t('certificates.creatifex.generate_hint') }}</p>
                </div>

                <form class="p-5 sm:p-6" @submit.prevent="generate">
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
                                    {{ batch.name }} · {{ t('certificates.creatifex.learners', { count: batch.students }) }}
                                </option>
                            </select>
                            <InputError class="mt-2" :message="form.errors.batch_id" />
                        </div>
                    </div>

                    <div class="mt-5 flex flex-wrap items-center gap-3">
                        <AppButton type="submit" :disabled="form.processing || !selectedBatch || selectedBatch.students === 0">
                            {{ t('certificates.creatifex.generate') }}
                        </AppButton>

                        <template v-if="certificates.length">
                            <AppButton variant="outline" size="sm" @click="openPrintView">{{ t('certificates.print') }}</AppButton>
                            <AppButton variant="outline" size="sm" :disabled="saving" @click="savePdf(certificates)">
                                {{ saving ? t('certificates.preparing_pdf') : t('certificates.save_pdf') }}
                            </AppButton>
                        </template>
                    </div>

                    <p v-if="selectedBatch && selectedBatch.students === 0" class="mt-3 text-sm text-navy-muted">
                        {{ t('certificates.batch_empty') }}
                    </p>
                </form>
            </section>

            <!-- Certificate previews -->
            <div v-if="certificates.length" class="vx-card overflow-hidden">
                <div class="border-b border-navy/8 px-5 py-4 sm:px-6">
                    <p class="text-sm font-medium text-navy-muted">
                        {{ t('certificates.count', { count: certificates.length }) }}
                    </p>
                </div>
                <div class="grid gap-6 p-5 sm:p-6 lg:grid-cols-2 2xl:grid-cols-3">
                    <div v-for="certificate in certificates" :key="certificate.id" class="overflow-hidden rounded-xl shadow-md ring-1 ring-navy/10">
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
                            :serial-position="certificate.serial_position"
                        />
                    </div>
                </div>
            </div>
        </div>
    </PortalLayout>
</template>
