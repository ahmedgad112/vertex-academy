<script setup>
import PrintSheets from '@/Pages/Admin/Certificates/Print.vue';
import { preloadCertificateDesigns } from '@/Composables/certificateDesign';
import { onMounted } from 'vue';

const props = defineProps({
    certificates: Array,
});

/**
 * Open the browser's print dialog right away so the student can save the certificate as a PDF.
 * A custom design is rendered first, so the dialog does not open on a blank page.
 */
onMounted(async () => {
    try {
        await preloadCertificateDesigns(props.certificates);
    } catch (error) {
        console.error(error);
    }

    setTimeout(() => window.print(), 600);
});
</script>

<template>
    <PrintSheets :certificates="certificates" />
</template>
