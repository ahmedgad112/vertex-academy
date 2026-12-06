<script setup>
import CertificateSheet from '@/Components/CertificateSheet.vue';
import PortalLayout from '@/Layouts/PortalLayout.vue';
import { useCertificatePdf } from '@/Composables/useCertificatePdf';
import { useLang } from '@/Composables/useLang';
import { useStudentLinks } from '@/Composables/usePortalLinks';
import { Head, Link } from '@inertiajs/vue3';
import { ref } from 'vue';

defineProps({
    certificates: {
        type: Array,
        default: () => [],
    },
});

const { t } = useLang();
const { links } = useStudentLinks();
const { saving, failed, savePdf, saveImage } = useCertificatePdf();
const busyId = ref(null);

const runDownload = async (certificate, action) => {
    if (saving.value) {
        return;
    }

    busyId.value = certificate.id;

    try {
        await action([certificate]);
    } finally {
        busyId.value = null;
    }
};
</script>

<template>
    <Head :title="t('portal.certificates')" />

    <PortalLayout portal="student" :title="t('portal.learner')" :links="links">
        <template #header>
            <div>
                <p class="vx-mono-label">{{ t('student.certificates.eyebrow') }}</p>
                <h2 class="mt-1 font-display text-3xl font-semibold text-vx-ink">{{ t('portal.certificates') }}</h2>
                <p class="mt-1 text-sm text-vx-muted">{{ t('student.certificates.lead') }}</p>
            </div>
        </template>

        <div class="mx-auto max-w-5xl space-y-6 px-3 py-6 sm:px-6 sm:py-8 lg:px-8">
            <p v-if="!certificates.length" class="vx-card p-5 text-sm text-vx-muted sm:p-6">
                {{ t('student.certificates.empty') }}
            </p>

            <p v-if="failed" class="text-sm text-red-700">{{ t('student.certificate.failed') }}</p>

            <article
                v-for="certificate in certificates"
                :key="certificate.id"
                class="vx-card min-w-0 overflow-hidden"
            >
                <div class="flex flex-col gap-3 border-b border-vx-line/15 px-4 py-4 sm:flex-row sm:flex-wrap sm:items-start sm:justify-between sm:px-5">
                    <div class="min-w-0">
                        <h3 class="break-words font-display text-lg font-semibold text-vx-ink sm:text-xl">
                            {{ certificate.course }}
                        </h3>
                        <p class="mt-1 break-all text-xs text-vx-muted">
                            {{ t('public.certificates.serial') }}:
                            <span class="font-mono text-vx-ink">{{ certificate.serial }}</span>
                        </p>
                        <p v-if="certificate.issued_at" class="text-xs text-vx-muted">
                            {{ t('public.certificates.issued') }}: {{ certificate.issued_at }}
                        </p>
                    </div>
                    <div class="grid grid-cols-2 gap-2 sm:flex sm:flex-wrap">
                        <Link :href="certificate.view_url" class="vx-btn vx-btn-sm vx-btn-outline w-full sm:w-auto">
                            {{ t('student.certificates.view') }}
                        </Link>
                        <button
                            type="button"
                            class="vx-btn vx-btn-sm vx-btn-outline w-full sm:w-auto"
                            :disabled="saving && busyId === certificate.id"
                            @click="runDownload(certificate, saveImage)"
                        >
                            {{ t('student.certificates.download_image') }}
                        </button>
                        <button
                            type="button"
                            class="vx-btn vx-btn-sm vx-btn-solid w-full sm:w-auto"
                            :disabled="saving && busyId === certificate.id"
                            @click="runDownload(certificate, savePdf)"
                        >
                            {{ t('student.certificates.download_pdf') }}
                        </button>
                        <Link
                            :href="certificate.pdf_url"
                            class="vx-btn vx-btn-sm vx-btn-ghost w-full sm:w-auto"
                            target="_blank"
                            rel="noopener"
                        >
                            {{ t('student.certificate.print') }}
                        </Link>
                    </div>
                </div>

                <div class="bg-vx-elevated/30 p-3 sm:p-5">
                    <div class="-mx-1 overflow-x-auto overscroll-x-contain sm:mx-0">
                        <div class="mx-auto min-w-[20rem] max-w-3xl shadow-sm ring-1 ring-vx-line/15">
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
            </article>
        </div>
    </PortalLayout>
</template>
