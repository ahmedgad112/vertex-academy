<script setup>
import InputError from '@/Components/InputError.vue';
import AppButton from '@/Components/AppButton.vue';
import { useLang } from '@/Composables/useLang';
import { router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    courseId: { type: [Number, String], required: true },
    batches: { type: Array, default: () => [] },
    courseCertificates: { type: Array, default: () => [] },
    issuedCount: { type: Number, default: 0 },
    studentsCount: { type: Number, default: 0 },
    generateRoute: { type: String, required: true },
    publishRoute: { type: String, required: true },
    unpublishRoute: { type: String, required: true },
    graduatesRoute: { type: String, default: null },
    showBatchLinks: { type: Boolean, default: false },
});

const page = usePage();
const { t } = useLang();

const certificatesOpen = ref(false);

const generateForm = useForm({});
const selectionForm = useForm({ user_ids: [] });

const publishedCertificates = computed(() =>
    props.courseCertificates.filter((certificate) => certificate.published),
);

const publishedCount = computed(() => publishedCertificates.value.length);

const allSelected = computed(
    () =>
        props.courseCertificates.length > 0 &&
        props.courseCertificates.every((certificate) => selectionForm.user_ids.includes(certificate.user_id)),
);

const generate = () => {
    generateForm.post(props.generateRoute, {
        preserveScroll: true,
        onSuccess: () => {
            certificatesOpen.value = true;
        },
    });
};

const toggleSelectAll = () => {
    if (allSelected.value) {
        selectionForm.user_ids = [];
        return;
    }

    selectionForm.user_ids = props.courseCertificates.map((certificate) => certificate.user_id);
};

const toggleUser = (userId) => {
    if (selectionForm.user_ids.includes(userId)) {
        selectionForm.user_ids = selectionForm.user_ids.filter((id) => id !== userId);
        return;
    }

    selectionForm.user_ids = [...selectionForm.user_ids, userId];
};

const clearSelection = () => {
    selectionForm.reset();
    selectionForm.user_ids = [];
};

const publishSelected = () => {
    if (!selectionForm.user_ids.length) {
        return;
    }

    if (!window.confirm(t('admin.certificates.publish.confirm', { count: selectionForm.user_ids.length }))) {
        return;
    }

    selectionForm.post(props.publishRoute, {
        preserveScroll: true,
        onSuccess: clearSelection,
    });
};

const unpublishSelected = () => {
    if (!selectionForm.user_ids.length) {
        return;
    }

    if (!window.confirm(t('admin.certificates.unpublish.confirm', { count: selectionForm.user_ids.length }))) {
        return;
    }

    selectionForm.post(props.unpublishRoute, {
        preserveScroll: true,
        onSuccess: clearSelection,
    });
};

const toggleGraduatesVisibility = (certificate) => {
    if (!props.graduatesRoute) {
        return;
    }

    router.post(
        props.graduatesRoute,
        {
            user_ids: [certificate.user_id],
            show_on_graduates: !certificate.show_on_graduates,
        },
        { preserveScroll: true },
    );
};
</script>

<template>
    <section class="vx-card overflow-hidden">
        <!-- Section header -->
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

        <div v-if="courseCertificates.length">
            <!-- Collapsible publish section toggle -->
            <button
                type="button"
                class="flex w-full items-center gap-4 px-5 py-4 text-start transition hover:bg-ivory/80 sm:px-6"
                :aria-expanded="certificatesOpen"
                @click="certificatesOpen = !certificatesOpen"
            >
                <span class="min-w-0 flex-1">
                    <span class="block font-display text-base font-semibold text-navy">
                        {{ t('admin.certificates.publish.title') }}
                    </span>
                    <span class="mt-0.5 block text-sm text-navy-muted">
                        {{ t('admin.certificates.publish.lead') }}
                        · {{ t('admin.certificates.publish.list_count', { count: courseCertificates.length }) }}
                    </span>
                </span>
                <svg
                    class="h-5 w-5 shrink-0 text-navy-muted transition-transform"
                    :class="{ 'rotate-180': certificatesOpen }"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.8"
                    aria-hidden="true"
                >
                    <path d="M6 9l6 6 6-6" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
            </button>

            <div v-if="certificatesOpen" class="border-t border-navy/8">
                <!-- Bulk action bar -->
                <div class="flex flex-wrap items-center gap-3 border-b border-navy/8 bg-ivory/50 px-5 py-3 sm:px-6">
                    <AppButton
                        type="button"
                        :disabled="selectionForm.processing || !selectionForm.user_ids.length"
                        @click="publishSelected"
                    >
                        {{ t('admin.certificates.publish.submit', { count: selectionForm.user_ids.length }) }}
                    </AppButton>
                    <AppButton
                        type="button"
                        variant="danger"
                        :disabled="selectionForm.processing || !selectionForm.user_ids.length"
                        @click="unpublishSelected"
                    >
                        {{ t('admin.certificates.unpublish.submit', { count: selectionForm.user_ids.length }) }}
                    </AppButton>
                    <InputError :message="selectionForm.errors.user_ids || page.props.errors?.user_ids" />
                </div>

                <!-- Certificates table -->
                <div class="overflow-x-auto">
                    <table class="min-w-full text-start text-sm">
                        <thead class="border-b border-navy/10 bg-ivory/90">
                            <tr>
                                <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">
                                    <label class="inline-flex cursor-pointer items-center gap-2">
                                        <input
                                            type="checkbox"
                                            class="rounded border-navy/30"
                                            :disabled="!courseCertificates.length"
                                            :checked="allSelected"
                                            @change="toggleSelectAll"
                                        />
                                        {{ t('admin.certificates.publish.select_all') }}
                                    </label>
                                </th>
                                <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">
                                    {{ t('admin.certificates.publish.learner') }}
                                </th>
                                <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">
                                    {{ t('admin.certificates.publish.batch') }}
                                </th>
                                <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">
                                    {{ t('admin.certificates.publish.status') }}
                                </th>
                                <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">
                                    {{ t('admin.certificates.graduates.column') }}
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-navy/8">
                            <tr
                                v-for="certificate in courseCertificates"
                                :key="certificate.id"
                                class="transition hover:bg-teal-mist/30"
                            >
                                <td class="px-5 py-4 text-start">
                                    <input
                                        type="checkbox"
                                        class="rounded border-navy/30"
                                        :checked="selectionForm.user_ids.includes(certificate.user_id)"
                                        @change="toggleUser(certificate.user_id)"
                                    />
                                </td>
                                <td class="px-5 py-4 text-start">
                                    <p class="font-medium text-navy">{{ certificate.name }}</p>
                                    <p class="mt-0.5 text-xs text-navy-muted">
                                        <span dir="ltr">{{ certificate.email }}</span>
                                    </p>
                                </td>
                                <td class="px-5 py-4 text-start text-navy-muted">{{ certificate.batch || '—' }}</td>
                                <td class="px-5 py-4 text-start">
                                    <span
                                        class="inline-flex rounded-full px-2.5 py-1 text-[0.65rem] font-semibold uppercase tracking-[0.1em]"
                                        :class="
                                            certificate.published
                                                ? 'bg-teal-mist text-teal-dark'
                                                : 'bg-ivory text-navy-muted'
                                        "
                                    >
                                        {{
                                            certificate.published
                                                ? t('admin.certificates.publish.published')
                                                : t('admin.certificates.publish.draft')
                                        }}
                                    </span>
                                </td>
                                <td class="px-5 py-4 text-start">
                                    <label
                                        v-if="certificate.published && graduatesRoute"
                                        class="inline-flex cursor-pointer items-center gap-2 text-xs font-semibold text-navy"
                                    >
                                        <input
                                            type="checkbox"
                                            class="rounded border-navy/30"
                                            :checked="certificate.show_on_graduates"
                                            @change="toggleGraduatesVisibility(certificate)"
                                        />
                                        {{ t('admin.certificates.graduates.toggle') }}
                                    </label>
                                    <span v-else class="text-xs text-navy-muted">—</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>
</template>
