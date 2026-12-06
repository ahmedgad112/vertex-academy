<script setup>
import CertificateSheet from '@/Components/CertificateSheet.vue';
import PortalLayout from '@/Layouts/PortalLayout.vue';
import { preloadCertificateDesigns } from '@/Composables/certificateDesign';
import { useCertificatePdf } from '@/Composables/useCertificatePdf';
import { useLang } from '@/Composables/useLang';
import { useStudentLinks } from '@/Composables/usePortalLinks';
import { Head, Link } from '@inertiajs/vue3';

const props = defineProps({
    course: Object,
    certificate: Object,
    pdfUrl: String,
});

const { t } = useLang();
const { saving, failed, savePdf } = useCertificatePdf();
const { links } = useStudentLinks();

// Warm the design cache as soon as this page mounts so CertificateSheet does not flash blank.
preloadCertificateDesigns([props.certificate]);
</script>

<template>
    <Head :title="t('student.certificate.title')" />

    <PortalLayout portal="student" :title="t('portal.learner')" :links="links">
        <template #header>
            <div class="min-w-0">
                <Link :href="route('student.courses.learn', course.slug)" class="vx-mono-label break-words">
                    <span aria-hidden="true" class="inline-block rtl:rotate-180">←</span>
                    {{ course.title }}
                </Link>
                <h2 class="mt-2 font-display text-2xl font-semibold text-vx-ink sm:text-3xl">
                    {{ t('student.certificate.title') }}
                </h2>
            </div>
        </template>

        <div class="px-3 py-6 sm:px-6 sm:py-8 lg:px-8">
            <div class="mx-auto max-w-4xl space-y-5">
                <div class="-mx-1 overflow-x-auto overscroll-x-contain sm:mx-0">
                    <div class="min-w-[20rem] shadow-lg ring-1 ring-vx-line/20">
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

                <div class="flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center sm:justify-end">
                    <p v-if="failed" class="order-last text-sm text-red-700 sm:order-first sm:me-auto">
                        {{ t('student.certificate.failed') }}
                    </p>
                    <a :href="pdfUrl" target="_blank" rel="noopener" class="vx-btn vx-btn-outline w-full sm:w-auto">
                        {{ t('student.certificate.print') }}
                    </a>
                    <button
                        type="button"
                        class="vx-btn vx-btn-primary w-full sm:w-auto"
                        :disabled="saving"
                        @click="savePdf([certificate])"
                    >
                        {{ t('student.certificate.save_pdf') }}
                    </button>
                </div>
            </div>
        </div>
    </PortalLayout>
</template>
