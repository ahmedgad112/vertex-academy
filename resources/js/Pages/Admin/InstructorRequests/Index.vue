<script setup>
import { askConfirm } from '@/Composables/useConfirm';
import AppButton from '@/Components/AppButton.vue';
import PortalLayout from '@/Layouts/PortalLayout.vue';
import { useAdminLinks } from '@/Composables/useAdminLinks';
import { useLang } from '@/Composables/useLang';
import { Head, Link, router, usePage } from '@inertiajs/vue3';

const props = defineProps({
    requests: { type: Array, default: () => [] },
    status: { type: String, default: 'pending' },
    counts: { type: Object, default: () => ({}) },
});

const page = usePage();
const { t } = useLang();
const { links } = useAdminLinks();

const TABS = ['pending', 'approved', 'rejected'];

const approve = async (request) => {
    if (await askConfirm(t('admin.instructor_requests.approve_confirm', { name: request.name }), { tone: 'primary' })) {
        router.patch(route('admin.instructor-requests.approve', request.id), {}, { preserveScroll: true });
    }
};

const reject = (request) => {
    const note = prompt(t('admin.instructor_requests.reject_prompt', { name: request.name }));
    if (note !== null) {
        router.patch(route('admin.instructor-requests.reject', request.id), { note }, { preserveScroll: true });
    }
};

const details = (request) => [
    ['admin.instructor_requests.field.job_title', request.job_title],
    ['admin.instructor_requests.field.workplace', request.workplace],
    ['admin.instructor_requests.field.nationality', request.nationality],
    ['admin.instructor_requests.field.country', request.country],
    ['admin.instructor_requests.field.phone', request.phone],
    ['admin.instructor_requests.field.id_passport', request.id_passport],
];
</script>

<template>
    <Head :title="`${t('admin.instructor_requests.title')} · ${t('portal.admin')}`" />

    <PortalLayout portal="admin" :title="t('portal.admin')" :links="links">
        <template #header>
            <h2 class="font-display text-3xl font-semibold tracking-tight text-navy sm:text-4xl">{{ t('admin.instructor_requests.title') }}</h2>
            <p class="mt-2 max-w-2xl text-sm leading-relaxed text-navy-muted">{{ t('admin.instructor_requests.lead') }}</p>
        </template>

        <div class="space-y-5 px-4 py-8 sm:px-6 lg:px-8">
            <div v-if="page.props.flash?.success" class="rounded-xl border border-teal/30 bg-teal-mist px-4 py-3 text-sm text-teal-dark">
                {{ page.props.flash.success }}
            </div>

            <div class="flex flex-wrap gap-2">
                <Link
                    v-for="tab in TABS"
                    :key="tab"
                    :href="route('admin.instructor-requests.index', { status: tab })"
                    preserve-scroll
                    class="rounded-full px-4 py-2 text-sm font-semibold transition"
                    :class="status === tab ? 'bg-navy text-white' : 'bg-navy/[0.05] text-navy hover:bg-navy/10'"
                >
                    {{ t(`admin.instructor_requests.status.${tab}`) }}
                    <span class="ms-1 opacity-70">{{ counts[tab] ?? 0 }}</span>
                </Link>
            </div>

            <p v-if="!requests.length" class="vx-card px-5 py-14 text-center text-sm text-navy-muted">{{ t(`admin.instructor_requests.empty_${status}`) }}</p>

            <div v-else class="grid gap-5 xl:grid-cols-2">
                <article v-for="request in requests" :key="request.id" class="vx-card flex flex-col overflow-hidden">
                    <div class="flex items-start gap-4 border-b border-navy/8 p-5">
                        <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-navy font-display text-lg font-semibold text-gold">
                            {{ (request.name || '?').charAt(0).toUpperCase() }}
                        </span>
                        <div class="min-w-0 flex-1">
                            <h3 class="truncate font-display text-xl font-semibold text-navy">{{ request.name }}</h3>
                            <a :href="`mailto:${request.email}`" class="block truncate text-sm text-teal-dark hover:underline" dir="ltr">{{ request.email }}</a>
                            <p class="mt-1 text-xs text-navy-muted">{{ t('admin.instructor_requests.submitted', { date: request.submitted_at }) }}</p>
                        </div>
                    </div>

                    <dl class="grid flex-1 gap-x-6 gap-y-3 p-5 sm:grid-cols-2">
                        <div v-for="[label, value] in details(request)" :key="label" class="min-w-0">
                            <dt class="text-[0.68rem] font-semibold uppercase tracking-[0.12em] text-navy-muted rtl:tracking-normal">{{ t(label) }}</dt>
                            <dd class="mt-0.5 break-words text-sm font-medium text-navy">{{ value || '—' }}</dd>
                        </div>
                    </dl>

                    <div class="flex flex-wrap gap-2 px-5 pb-4">
                        <a v-if="request.id_document_url" :href="request.id_document_url" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded-lg border border-navy/15 px-3 py-1.5 text-xs font-semibold text-navy transition hover:border-teal hover:text-teal-dark">
                            📄 {{ t('admin.instructor_requests.view_id') }}
                        </a>
                        <a v-if="request.certificate_url" :href="request.certificate_url" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded-lg border border-navy/15 px-3 py-1.5 text-xs font-semibold text-navy transition hover:border-teal hover:text-teal-dark">
                            🎓 {{ t('admin.instructor_requests.view_certificate') }}
                        </a>
                    </div>

                    <div v-if="status !== 'pending'" class="border-t border-navy/8 bg-ivory/50 px-5 py-3 text-xs text-navy-muted">
                        {{ t('admin.instructor_requests.reviewed', { name: request.reviewer || '—', date: request.reviewed_at || '—' }) }}
                        <span v-if="request.review_note" class="mt-1 block text-navy">“{{ request.review_note }}”</span>
                    </div>

                    <div class="flex flex-wrap justify-end gap-2 border-t border-navy/8 bg-ivory/50 px-5 py-3">
                        <AppButton v-if="status !== 'rejected'" variant="danger" size="sm" @click="reject(request)">{{ t('admin.instructor_requests.reject') }}</AppButton>
                        <AppButton v-if="status !== 'approved'" size="sm" @click="approve(request)">{{ t('admin.instructor_requests.approve') }}</AppButton>
                    </div>
                </article>
            </div>
        </div>
    </PortalLayout>
</template>
