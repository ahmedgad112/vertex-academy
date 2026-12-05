<script setup>
import CertificateSheet from '@/Components/CertificateSheet.vue';
import MarketingLayout from '@/Layouts/MarketingLayout.vue';
import { useCertificatePdf } from '@/Composables/useCertificatePdf';
import { useLang } from '@/Composables/useLang';
import { Head, Link } from '@inertiajs/vue3';
import { ref } from 'vue';

defineProps({
    graduate: Object,
    courses: Array,
    certificates: Array,
    viewerIsAdmin: { type: Boolean, default: false },
    canDownloadCertificates: { type: Boolean, default: false },
    canLogin: Boolean,
    canRegister: Boolean,
});

const { t } = useLang();
const { saving, failed, savePdf, saveImage } = useCertificatePdf();
const busyCertificateId = ref(null);

const downloadPdf = async (certificate) => {
    busyCertificateId.value = certificate.id;
    await savePdf([certificate]);
    busyCertificateId.value = null;
};

const downloadImage = async (certificate) => {
    busyCertificateId.value = certificate.id;
    await saveImage([certificate], 'png');
    busyCertificateId.value = null;
};
</script>

<template>
    <Head :title="graduate.name">
        <meta name="robots" content="noindex, nofollow" />
    </Head>

    <MarketingLayout :can-login="canLogin" :can-register="canRegister">
        <section class="vx-grid-bg border-b border-vx-line/20 py-16 sm:py-20">
            <div class="section-shell max-w-4xl">
                <Link :href="route('graduates.index')" class="eyebrow transition hover:text-vx-accent-hover">
                    <span aria-hidden="true" class="inline-block rtl:rotate-180">←</span>
                    {{ t('graduates.back') }}
                </Link>

                <div class="mt-8 flex flex-col items-start gap-6 sm:flex-row sm:items-center">
                    <div class="h-32 w-32 shrink-0 overflow-hidden rounded-full ring-1 ring-vx-line/30">
                        <img
                            v-if="graduate.photo_url"
                            :src="graduate.photo_url"
                            :alt="graduate.name"
                            class="h-full w-full object-cover"
                        />
                        <div
                            v-else
                            class="flex h-full w-full items-center justify-center bg-vx-elevated font-display text-4xl text-vx-muted"
                            aria-hidden="true"
                        >
                            {{ graduate.name.charAt(0) }}
                        </div>
                    </div>
                    <div>
                        <p class="eyebrow">{{ t('graduates.profile_eyebrow') }}</p>
                        <h1 class="mt-2 font-display text-4xl font-medium tracking-tight text-vx-ink sm:text-5xl">
                            {{ graduate.name }}
                        </h1>
                        <p v-if="graduate.affiliation" class="mt-3 text-lg text-vx-muted">{{ graduate.affiliation }}</p>
                        <p v-else class="mt-3 text-sm text-vx-muted">{{ t('graduates.no_affiliation') }}</p>
                        <p v-if="viewerIsAdmin" class="mt-3 text-xs font-semibold uppercase tracking-[0.14em] text-vx-accent rtl:tracking-normal">
                            {{ t('graduates.admin_preview') }}
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <section class="py-16 sm:py-20">
            <div class="section-shell max-w-4xl space-y-12">
                <div>
                    <p class="eyebrow">{{ t('graduates.courses_eyebrow') }}</p>
                    <div class="gold-rule mt-6" />
                    <p v-if="!courses.length" class="mt-6 text-sm text-vx-muted">{{ t('graduates.no_courses') }}</p>
                    <ul v-else class="mt-6 space-y-3">
                        <li
                            v-for="(course, index) in courses"
                            :key="`${course.title}-${index}`"
                            class="vx-card flex flex-wrap items-baseline justify-between gap-2 p-5"
                        >
                            <span class="font-display text-lg font-semibold text-vx-ink">{{ course.title }}</span>
                            <span v-if="course.completed_at" class="text-sm text-vx-muted">
                                {{ t('graduates.completed_on', { date: course.completed_at }) }}
                            </span>
                        </li>
                    </ul>
                </div>

                <div>
                    <p class="eyebrow">{{ t('graduates.certificates_eyebrow') }}</p>
                    <div class="gold-rule mt-6" />
                    <p v-if="!certificates.length" class="mt-6 text-sm text-vx-muted">{{ t('public.certificates.none') }}</p>
                    <div v-else class="mt-6 space-y-8">
                        <article v-for="certificate in certificates" :key="certificate.id" class="space-y-3">
                            <div class="flex flex-wrap items-baseline justify-between gap-2">
                                <div>
                                    <p class="font-semibold text-vx-ink">{{ certificate.course || '—' }}</p>
                                    <p class="mt-1 text-sm text-vx-muted">
                                        {{ t('public.certificates.serial') }}:
                                        <span class="font-mono text-vx-ink">{{ certificate.serial }}</span>
                                    </p>
                                    <p class="text-sm text-vx-muted">
                                        {{ t('public.certificates.issued') }}: {{ certificate.issued_at || '—' }}
                                    </p>
                                </div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span
                                        v-if="viewerIsAdmin"
                                        class="rounded-sm px-2 py-0.5 text-[0.65rem] font-semibold uppercase tracking-[0.1em]"
                                        :class="
                                            certificate.published
                                                ? 'bg-vx-accent/15 text-vx-accent'
                                                : 'bg-vx-elevated text-vx-muted'
                                        "
                                    >
                                        {{
                                            certificate.published
                                                ? t('admin.certificates.publish.published')
                                                : t('admin.certificates.publish.draft')
                                        }}
                                    </span>
                                    <template v-if="canDownloadCertificates">
                                        <button
                                            type="button"
                                            class="vx-btn vx-btn-sm vx-btn-outline"
                                            :disabled="saving && busyCertificateId === certificate.id"
                                            @click="downloadImage(certificate)"
                                        >
                                            {{ t('graduates.download_image') }}
                                        </button>
                                        <button
                                            type="button"
                                            class="vx-btn vx-btn-sm vx-btn-solid"
                                            :disabled="saving && busyCertificateId === certificate.id"
                                            @click="downloadPdf(certificate)"
                                        >
                                            {{ t('graduates.download_pdf') }}
                                        </button>
                                    </template>
                                </div>
                            </div>
                            <p v-if="canDownloadCertificates && failed" class="text-sm text-red-700">
                                {{ t('graduates.download_failed') }}
                            </p>
                            <div class="overflow-x-auto">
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
                        </article>
                    </div>
                    <p class="mt-4 text-xs text-vx-muted" data-testid="certificate-count">
                        {{ t('graduates.certificates_count', { count: certificates.length }) }}
                    </p>
                </div>
            </div>
        </section>
    </MarketingLayout>
</template>
