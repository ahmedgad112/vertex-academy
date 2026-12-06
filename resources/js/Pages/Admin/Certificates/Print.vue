<script setup>
import CertificateSheet from '@/Components/CertificateSheet.vue';
import { useCertificatePdf } from '@/Composables/useCertificatePdf';
import { useLang } from '@/Composables/useLang';
import { Head } from '@inertiajs/vue3';

const props = defineProps({
    certificates: Array,
});

const { t } = useLang();
const { saving, failed, savePdf } = useCertificatePdf();

const printPage = () => window.print();

const savePdfFile = () => savePdf(props.certificates);
</script>

<template>
    <Head :title="t('certificates.head')" />

    <div class="print-toolbar fixed inset-x-0 top-0 z-10 flex items-center justify-end gap-3 bg-white/95 px-4 py-3 shadow">
        <span v-if="failed" class="text-xs text-red-700">{{ t('certificates.pdf_failed') }}</span>
        <button
            type="button"
            class="vx-btn vx-btn-sm vx-btn-solid"
            @click="printPage"
        >
            {{ t('certificates.print') }}
        </button>
        <button
            type="button"
            class="vx-btn vx-btn-sm vx-btn-solid disabled:opacity-50"
            :disabled="saving"
            @click="savePdfFile"
        >
            {{ saving ? t('certificates.preparing_pdf') : t('certificates.save_pdf') }}
        </button>
    </div>

    <div class="print-pages">
        <div v-for="certificate in certificates" :key="certificate.id" class="print-page">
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
</template>

<style>
@page {
    size: A4 landscape;
    margin: 0;
}

.print-toolbar {
    print-color-adjust: exact;
    -webkit-print-color-adjust: exact;
}

.print-pages {
    padding-top: 4.5rem;
}

.print-page {
    width: 100%;
    max-width: 1100px;
    margin: 0 auto 1.5rem;
}

@media print {
    .print-toolbar {
        display: none !important;
    }

    .print-pages {
        padding-top: 0;
    }

    .print-page {
        max-width: none;
        margin: 0;
        page-break-after: always;
        break-after: page;
    }

    .print-page:last-child {
        page-break-after: auto;
        break-after: auto;
    }
}
</style>
