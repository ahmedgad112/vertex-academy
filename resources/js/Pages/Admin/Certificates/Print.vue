<script setup>
import CertificateSheet from '@/Components/CertificateSheet.vue';
import { useCertificatePdf } from '@/Composables/useCertificatePdf';
import { Head } from '@inertiajs/vue3';

const props = defineProps({
    certificates: Array,
});

const { saving, failed, savePdf } = useCertificatePdf();

const printPage = () => window.print();

const savePdfFile = () => savePdf(props.certificates);
</script>

<template>
    <Head title="Certificates" />

    <div class="print-toolbar fixed inset-x-0 top-0 z-10 flex items-center justify-end gap-3 bg-white/95 px-4 py-3 shadow">
        <span v-if="failed" class="text-xs text-red-700">The PDF could not be created.</span>
        <button
            type="button"
            class="vx-btn vx-btn-sm vx-btn-solid"
            @click="printPage"
        >
            Print
        </button>
        <button
            type="button"
            class="vx-btn vx-btn-sm vx-btn-solid disabled:opacity-50"
            :disabled="saving"
            @click="savePdfFile"
        >
            {{ saving ? 'Preparing PDF…' : 'Save as PDF' }}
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
            />
        </div>
    </div>
</template>

<style>
@page {
    size: A4 landscape;
    margin: 0;
}

.print-pages {
    padding-top: 4rem;
}

.print-page {
    width: 297mm;
    margin: 0 auto 1rem;
    break-after: page;
}

@media print {
    .print-toolbar {
        display: none;
    }

    .print-pages {
        padding-top: 0;
    }

    .print-page {
        margin: 0;
        height: 210mm;
        overflow: hidden;
    }
}
</style>
