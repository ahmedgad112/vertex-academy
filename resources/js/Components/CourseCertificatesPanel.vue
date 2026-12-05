<script setup>
import DangerButton from '@/Components/DangerButton.vue';
import InputError from '@/Components/InputError.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { useLang } from '@/Composables/useLang';
import { Link, useForm, usePage } from '@inertiajs/vue3';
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
    showBatchLinks: { type: Boolean, default: false },
});

const page = usePage();
const { t } = useLang();

const certificatesOpen = ref(false);

const generateForm = useForm({});
const publishForm = useForm({ user_ids: [] });
const unpublishForm = useForm({ user_ids: [] });

const unpublishedCertificates = computed(() =>
    props.courseCertificates.filter((certificate) => !certificate.published),
);

const publishedCertificates = computed(() =>
    props.courseCertificates.filter((certificate) => certificate.published),
);

const publishedCount = computed(() => publishedCertificates.value.length);

const allUnpublishedSelected = computed(
    () =>
        unpublishedCertificates.value.length > 0 &&
        unpublishedCertificates.value.every((certificate) =>
            publishForm.user_ids.includes(certificate.user_id),
        ),
);

const allPublishedSelected = computed(
    () =>
        publishedCertificates.value.length > 0 &&
        publishedCertificates.value.every((certificate) =>
            unpublishForm.user_ids.includes(certificate.user_id),
        ),
);

const generate = () => {
    generateForm.post(props.generateRoute, {
        preserveScroll: true,
        onSuccess: () => {
            certificatesOpen.value = true;
        },
    });
};

const togglePublishAll = () => {
    if (allUnpublishedSelected.value) {
        publishForm.user_ids = [];
        return;
    }

    publishForm.user_ids = unpublishedCertificates.value.map((certificate) => certificate.user_id);
};

const toggleUnpublishAll = () => {
    if (allPublishedSelected.value) {
        unpublishForm.user_ids = [];
        return;
    }

    unpublishForm.user_ids = publishedCertificates.value.map((certificate) => certificate.user_id);
};

const togglePublishUser = (userId) => {
    if (publishForm.user_ids.includes(userId)) {
        publishForm.user_ids = publishForm.user_ids.filter((id) => id !== userId);
        return;
    }

    publishForm.user_ids = [...publishForm.user_ids, userId];
};

const toggleUnpublishUser = (userId) => {
    if (unpublishForm.user_ids.includes(userId)) {
        unpublishForm.user_ids = unpublishForm.user_ids.filter((id) => id !== userId);
        return;
    }

    unpublishForm.user_ids = [...unpublishForm.user_ids, userId];
};

const publishSelected = () => {
    if (!publishForm.user_ids.length) {
        return;
    }

    if (!window.confirm(t('admin.certificates.publish.confirm', { count: publishForm.user_ids.length }))) {
        return;
    }

    publishForm.post(props.publishRoute, {
        preserveScroll: true,
        onSuccess: () => {
            publishForm.reset();
            publishForm.user_ids = [];
        },
    });
};

const unpublishSelected = () => {
    if (!unpublishForm.user_ids.length) {
        return;
    }

    if (!window.confirm(t('admin.certificates.unpublish.confirm', { count: unpublishForm.user_ids.length }))) {
        return;
    }

    unpublishForm.post(props.unpublishRoute, {
        preserveScroll: true,
        onSuccess: () => {
            unpublishForm.reset();
            unpublishForm.user_ids = [];
        },
    });
};
</script>

<template>
    <section class="border border-navy/10 bg-white overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-navy/10 p-5">
            <div class="min-w-0">
                <h3 class="font-display text-xl font-semibold text-navy">{{ t('admin.certificates.section_title') }}</h3>
                <p class="mt-1 text-sm text-navy-muted">
                    {{ t('admin.certificates.section_lead', { issued: issuedCount, published: publishedCount, students: studentsCount }) }}
                </p>
                <ul v-if="batches.length" class="mt-2 text-sm text-navy-muted">
                    <li v-for="batch in batches" :key="batch.id">
                        {{ batch.name }} · {{ batch.students }} students ·
                        {{ t('admin.certificates.batch_counts', { total: batch.certificates, published: batch.published_certificates }) }}
                        <Link
                            v-if="showBatchLinks && batch.certificates"
                            :href="route('admin.certificates.index', { batch: batch.id })"
                            class="ms-2 font-semibold text-teal underline"
                        >
                            {{ t('admin.certificates.view') }}
                        </Link>
                    </li>
                </ul>
                <p v-else class="mt-2 text-sm text-red-700">{{ t('admin.certificates.no_batch') }}</p>
            </div>

            <form @submit.prevent="generate">
                <PrimaryButton :disabled="generateForm.processing || !batches.length">
                    {{ t('admin.certificates.generate') }}
                </PrimaryButton>
                <InputError class="mt-2" :message="page.props.errors?.certificates" />
            </form>
        </div>

        <div v-if="courseCertificates.length">
            <button
                type="button"
                class="flex w-full items-center gap-4 p-5 text-start transition hover:bg-ivory/80"
                :aria-expanded="certificatesOpen"
                @click="certificatesOpen = !certificatesOpen"
            >
                <span class="min-w-0 flex-1">
                    <span class="block font-display text-lg font-semibold text-navy">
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

            <div v-if="certificatesOpen" class="space-y-4 border-t border-navy/10 p-5">
                <div class="flex flex-wrap items-center gap-3">
                    <PrimaryButton
                        type="button"
                        :disabled="publishForm.processing || !publishForm.user_ids.length"
                        @click="publishSelected"
                    >
                        {{ t('admin.certificates.publish.submit', { count: publishForm.user_ids.length }) }}
                    </PrimaryButton>
                    <DangerButton
                        type="button"
                        :disabled="unpublishForm.processing || !unpublishForm.user_ids.length"
                        @click="unpublishSelected"
                    >
                        {{ t('admin.certificates.unpublish.submit', { count: unpublishForm.user_ids.length }) }}
                    </DangerButton>
                </div>
                <InputError :message="publishForm.errors.user_ids || unpublishForm.errors.user_ids || page.props.errors?.user_ids" />

                <div class="overflow-x-auto border border-navy/10">
                    <table class="min-w-full divide-y divide-navy/10 text-start text-sm">
                        <thead class="bg-ivory">
                            <tr>
                                <th class="px-4 py-3">
                                    <label class="inline-flex items-center gap-2 font-semibold text-navy">
                                        <input
                                            type="checkbox"
                                            class="rounded border-navy/30"
                                            :disabled="!unpublishedCertificates.length"
                                            :checked="allUnpublishedSelected"
                                            @change="togglePublishAll"
                                        />
                                        {{ t('admin.certificates.publish.select_all') }}
                                    </label>
                                </th>
                                <th class="px-4 py-3">
                                    <label class="inline-flex items-center gap-2 font-semibold text-navy">
                                        <input
                                            type="checkbox"
                                            class="rounded border-navy/30"
                                            :disabled="!publishedCertificates.length"
                                            :checked="allPublishedSelected"
                                            @change="toggleUnpublishAll"
                                        />
                                        {{ t('admin.certificates.unpublish.select_all') }}
                                    </label>
                                </th>
                                <th class="px-4 py-3 font-semibold text-navy">{{ t('admin.certificates.publish.student') }}</th>
                                <th class="px-4 py-3 font-semibold text-navy">{{ t('admin.certificates.publish.batch') }}</th>
                                <th class="px-4 py-3 font-semibold text-navy">{{ t('admin.certificates.publish.status') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-navy/10">
                            <tr v-for="certificate in courseCertificates" :key="certificate.id">
                                <td class="px-4 py-3">
                                    <input
                                        v-if="!certificate.published"
                                        type="checkbox"
                                        class="rounded border-navy/30"
                                        :checked="publishForm.user_ids.includes(certificate.user_id)"
                                        @change="togglePublishUser(certificate.user_id)"
                                    />
                                    <span v-else class="text-xs text-navy-muted">—</span>
                                </td>
                                <td class="px-4 py-3">
                                    <input
                                        v-if="certificate.published"
                                        type="checkbox"
                                        class="rounded border-navy/30"
                                        :checked="unpublishForm.user_ids.includes(certificate.user_id)"
                                        @change="toggleUnpublishUser(certificate.user_id)"
                                    />
                                    <span v-else class="text-xs text-navy-muted">—</span>
                                </td>
                                <td class="px-4 py-3">
                                    <p class="font-medium text-navy">{{ certificate.name }}</p>
                                    <p class="text-xs text-navy-muted">{{ certificate.email }}</p>
                                </td>
                                <td class="px-4 py-3 text-navy-muted">{{ certificate.batch || '—' }}</td>
                                <td class="px-4 py-3">
                                    <span
                                        class="rounded-sm px-2 py-0.5 text-[0.65rem] font-semibold uppercase tracking-[0.1em]"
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
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>
</template>
