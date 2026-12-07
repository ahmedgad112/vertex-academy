<script setup>
import InputError from '@/Components/InputError.vue';
import AppButton from '@/Components/AppButton.vue';
import { useLang } from '@/Composables/useLang';
import { useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    courseId: { type: [Number, String], required: true },
    batches: { type: Array, default: () => [] },
    courseCertificates: { type: Array, default: () => [] },
    issuedCount: { type: Number, default: 0 },
    studentsCount: { type: Number, default: 0 },
    generateRoute: { type: String, required: true },
    showBatchLinks: { type: Boolean, default: false },
});

const page = usePage();
const { t } = useLang();

const generateForm = useForm({});

const publishedCount = computed(
    () => props.courseCertificates.filter((certificate) => certificate.published).length,
);

const generate = () => {
    generateForm.post(props.generateRoute, {
        preserveScroll: true,
    });
};
</script>

<template>
    <section class="vx-card overflow-hidden">
        <div class="flex flex-wrap items-start justify-between gap-4 border-b border-navy/8 px-5 py-5 sm:px-6">
            <div class="min-w-0">
                <p class="text-xs font-semibold uppercase tracking-[0.14em] text-gold-muted rtl:tracking-normal">
                    {{ t('admin.certificates.section_title') }}
                </p>
                <p class="mt-2 text-sm leading-relaxed text-navy-muted">
                    {{ t('admin.certificates.section_lead', { issued: issuedCount, published: publishedCount, students: studentsCount }) }}
                </p>

                <ul v-if="batches.length" class="mt-3 space-y-1.5 text-sm">
                    <li v-for="batch in batches" :key="batch.id" class="flex flex-wrap items-center gap-1.5 text-navy-muted">
                        <span class="font-medium text-navy">{{ batch.name }}</span>
                        <span class="text-navy/30" aria-hidden="true">·</span>
                        <span>{{ batch.students }} students</span>
                        <span class="text-navy/30" aria-hidden="true">·</span>
                        <span>{{ t('admin.certificates.batch_counts', { total: batch.certificates, published: batch.published_certificates }) }}</span>
                        <AppButton
                            v-if="showBatchLinks && batch.certificates"
                            :href="route('admin.certificates.index', { batch: batch.id })"
                            variant="soft"
                            size="sm"
                            class="ms-1"
                        >
                            {{ t('admin.certificates.view') }}
                        </AppButton>
                    </li>
                </ul>
                <p v-else class="mt-2 inline-flex rounded-md bg-red-50 px-3 py-1.5 text-sm text-red-700">
                    {{ t('admin.certificates.no_batch') }}
                </p>
            </div>

            <form @submit.prevent="generate">
                <AppButton type="submit" :disabled="generateForm.processing || !batches.length">
                    {{ t('admin.certificates.generate') }}
                </AppButton>
                <InputError class="mt-2" :message="page.props.errors?.certificates" />
            </form>
        </div>
    </section>
</template>
