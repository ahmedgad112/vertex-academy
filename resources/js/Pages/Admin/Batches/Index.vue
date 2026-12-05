<script setup>
import PortalLayout from '@/Layouts/PortalLayout.vue';
import ViewModeToggle from '@/Components/ViewModeToggle.vue';
import AppButton from '@/Components/AppButton.vue';
import { useAdminLinks } from '@/Composables/useAdminLinks';
import { useListViewMode } from '@/Composables/useListViewMode';
import { useLang } from '@/Composables/useLang';
import { Head, Link, usePage } from '@inertiajs/vue3';

defineProps({
    batches: Array,
    courses: Array,
});

const page = usePage();
const { links } = useAdminLinks();
const { t } = useLang();
const { viewMode } = useListViewMode('admin.batches');

const actionIcons = {
    open: 'M2.5 10C4.8 6.4 7.3 4.5 10 4.5S15.2 6.4 17.5 10C15.2 13.6 12.7 15.5 10 15.5S4.8 13.6 2.5 10zM10 7.25A2.75 2.75 0 1010 12.75 2.75 2.75 0 0010 7.25z',
    edit: 'M14.1 3.4a1.75 1.75 0 012.5 2.45l-9.2 9.2-3.15.7.7-3.15 9.15-9.2zM3.5 16.5h13',
    delete: 'M7.5 4.5V3.75A1.75 1.75 0 019.25 2h1.5A1.75 1.75 0 0112.5 3.75V4.5h4v1.5h-13V4.5H7.5zM5 7h10l-.7 9.1A1.75 1.75 0 0112.56 17.75H7.44A1.75 1.75 0 015.7 16.1L5 7z',
};

const iconButtonClass =
    'inline-flex h-9 w-9 items-center justify-center rounded-sm border border-navy/15 text-navy transition hover:border-navy/30 hover:bg-ivory focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-navy';
</script>

<template>
    <Head :title="t('admin.batches.title')" />

    <PortalLayout portal="admin" :title="t('portal.admin')" :links="links">
        <template #header>
            <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.2em] text-gold-muted rtl:tracking-normal">
                        {{ t('admin.batches.eyebrow') }}
                    </p>
                    <h2 class="mt-1 font-display text-3xl font-semibold text-navy">{{ t('admin.batches.title') }}</h2>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <ViewModeToggle v-model="viewMode" />
                    <AppButton :href="route('admin.batches.create')" size="sm">
                        {{ t('admin.batches.create') }}
                    </AppButton>
                </div>
            </div>
        </template>

        <div class="px-4 py-8 sm:px-6 lg:px-8">
            <div v-if="page.props.flash?.success" class="mb-5 border border-teal/30 bg-teal-mist px-4 py-3 text-sm text-teal-dark">
                {{ page.props.flash.success }}
            </div>

            <div v-if="viewMode === 'cards'" class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                <article
                    v-for="batch in batches"
                    :key="batch.id"
                    class="border border-navy/10 bg-white p-5"
                >
                    <p class="font-display text-xl font-semibold text-navy">{{ batch.name }}</p>
                    <p class="mt-1 text-sm text-navy-muted">{{ batch.course || '—' }}</p>
                    <dl class="mt-4 space-y-2 text-sm">
                        <div class="flex justify-between gap-3">
                            <dt class="text-navy-muted">{{ t('admin.batches.students') }}</dt>
                            <dd class="text-navy">{{ batch.students }}</dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-navy-muted">{{ t('admin.batches.certificates') }}</dt>
                            <dd class="text-navy">{{ batch.certificates }}</dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-navy-muted">{{ t('admin.batches.created') }}</dt>
                            <dd class="text-navy">{{ batch.created_at }}</dd>
                        </div>
                    </dl>
                    <div class="mt-4 flex flex-wrap gap-2">
                        <Link
                            :href="route('admin.batches.show', batch.id)"
                            :class="iconButtonClass"
                            :title="t('admin.batches.open')"
                            :aria-label="t('admin.batches.open')"
                        >
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" clip-rule="evenodd" :d="actionIcons.open" />
                            </svg>
                        </Link>
                        <Link
                            :href="route('admin.batches.edit', batch.id)"
                            :class="iconButtonClass"
                            :title="t('admin.batches.edit')"
                            :aria-label="t('admin.batches.edit')"
                        >
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" :d="actionIcons.edit" />
                            </svg>
                        </Link>
                        <Link
                            :href="route('admin.batches.delete', batch.id)"
                            :class="[iconButtonClass, 'text-rose-700 hover:border-rose-300 hover:bg-rose-50']"
                            :title="t('admin.batches.delete')"
                            :aria-label="t('admin.batches.delete')"
                        >
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" :d="actionIcons.delete" />
                            </svg>
                        </Link>
                    </div>
                </article>
                <p v-if="!batches.length" class="text-sm text-navy-muted">{{ t('admin.batches.empty') }}</p>
            </div>

            <div v-else class="overflow-x-auto border border-navy/10 bg-white">
                <table class="min-w-full text-sm">
                    <thead class="bg-ivory text-xs uppercase tracking-[0.14em] text-navy-muted">
                        <tr>
                            <th class="px-4 py-3 text-start">{{ t('admin.batches.batch') }}</th>
                            <th class="px-4 py-3 text-start">{{ t('admin.batches.courses') }}</th>
                            <th class="px-4 py-3 text-start">{{ t('admin.batches.students') }}</th>
                            <th class="px-4 py-3 text-start">{{ t('admin.batches.certificates') }}</th>
                            <th class="px-4 py-3 text-start">{{ t('admin.batches.created') }}</th>
                            <th class="px-4 py-3 text-start">{{ t('applicants.action') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-navy/10">
                        <tr v-for="batch in batches" :key="batch.id">
                            <td class="px-4 py-3 font-semibold text-navy">{{ batch.name }}</td>
                            <td class="px-4 py-3 text-navy-muted">{{ batch.course || '—' }}</td>
                            <td class="px-4 py-3 text-navy-muted">{{ batch.students }}</td>
                            <td class="px-4 py-3 text-navy-muted">{{ batch.certificates }}</td>
                            <td class="px-4 py-3 text-navy-muted">{{ batch.created_at }}</td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap gap-2">
                                    <Link
                                        :href="route('admin.batches.show', batch.id)"
                                        :class="iconButtonClass"
                                        :title="t('admin.batches.open')"
                                        :aria-label="t('admin.batches.open')"
                                    >
                                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                            <path fill-rule="evenodd" clip-rule="evenodd" :d="actionIcons.open" />
                                        </svg>
                                    </Link>
                                    <Link
                                        :href="route('admin.batches.edit', batch.id)"
                                        :class="iconButtonClass"
                                        :title="t('admin.batches.edit')"
                                        :aria-label="t('admin.batches.edit')"
                                    >
                                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" :d="actionIcons.edit" />
                                        </svg>
                                    </Link>
                                    <Link
                                        :href="route('admin.batches.delete', batch.id)"
                                        :class="[iconButtonClass, 'text-rose-700 hover:border-rose-300 hover:bg-rose-50']"
                                        :title="t('admin.batches.delete')"
                                        :aria-label="t('admin.batches.delete')"
                                    >
                                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" :d="actionIcons.delete" />
                                        </svg>
                                    </Link>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!batches.length">
                            <td colspan="6" class="px-4 py-6 text-center text-navy-muted">{{ t('admin.batches.empty') }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </PortalLayout>
</template>
