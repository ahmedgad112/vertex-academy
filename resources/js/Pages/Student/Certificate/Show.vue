<script setup>
import CertificateSheet from '@/Components/CertificateSheet.vue';
import PortalLayout from '@/Layouts/PortalLayout.vue';
import { useCertificatePdf } from '@/Composables/useCertificatePdf';
import { useLang } from '@/Composables/useLang';
import { useStudentLinks } from '@/Composables/usePortalLinks';
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    course: Object,
    certificate: Object,
    pdfUrl: String,
});

const { t } = useLang();
const { saving, failed, savePdf } = useCertificatePdf();
const { links } = useStudentLinks();
</script>

<template>
    <Head :title="t('student.certificate.title')" />

    <PortalLayout portal="student" :title="t('portal.student')" :links="links">
        <template #header>
            <div>
                <Link :href="route('student.courses.learn', course.slug)" class="vx-mono-label">
                    <span aria-hidden="true" class="inline-block rtl:rotate-180">←</span>
                    {{ course.title }}
                </Link>
                <h2 class="mt-2 font-display text-3xl font-semibold text-vx-ink">{{ t('student.certificate.title') }}</h2>
            </div>
        </template>

        <div class="px-4 py-8 sm:px-6 lg:px-8">
            <div class="mx-auto max-w-4xl space-y-5">
                <div class="shadow-lg ring-1 ring-vx-line/20">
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

                <div class="flex flex-wrap items-center justify-end gap-3">
                    <p v-if="failed" class="text-sm text-red-700">{{ t('student.certificate.failed') }}</p>
                    <a :href="pdfUrl" target="_blank" rel="noopener" class="vx-btn vx-btn-outline">
                        {{ t('student.certificate.print') }}
                    </a>
                    <button type="button" class="vx-btn vx-btn-primary" :disabled="saving" @click="savePdf([certificate])">
                        {{ t('student.certificate.save_pdf') }}
                    </button>
                </div>
            </div>
        </div>
    </PortalLayout>
</template>
