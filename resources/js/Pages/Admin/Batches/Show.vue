<script setup>
import AppButton from '@/Components/AppButton.vue';
import ViewModeToggle from '@/Components/ViewModeToggle.vue';
import PortalLayout from '@/Layouts/PortalLayout.vue';
import { useAdminLinks } from '@/Composables/useAdminLinks';
import { useListViewMode } from '@/Composables/useListViewMode';
import { useLang } from '@/Composables/useLang';
import { Head, usePage } from '@inertiajs/vue3';

defineProps({
    batch: { type: Object, required: true },
    courses: { type: Array, default: () => [] },
});

const page = usePage();
const { links } = useAdminLinks();
const { t } = useLang();
const { viewMode } = useListViewMode('admin.batches.show');
</script>

<template>
    <Head :title="batch.name" />

    <PortalLayout portal="admin" :title="t('portal.admin')" :links="links">
        <template #header>
            <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div class="min-w-0">
                    <AppButton :href="route('admin.batches.index')" variant="outline" size="sm">
                        {{ t('admin.batches.back') }}
                    </AppButton>
                    <h2 class="mt-3 font-display text-3xl font-semibold tracking-tight text-navy sm:text-4xl">
                        {{ batch.name }}
                    </h2>
                    <p class="mt-1 text-sm text-navy-muted">
                        {{ t('admin.batches.number_label', { number: batch.number }) }}
                        · {{ t('attendance.learners_count', { count: batch.students }) }}
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <ViewModeToggle v-model="viewMode" />
                    <AppButton :href="route('admin.batches.edit', batch.id)" size="sm" class="shrink-0">
                        {{ t('admin.batches.edit') }}
                    </AppButton>
                </div>
            </div>
        </template>

        <div class="space-y-5 px-4 py-8 sm:px-6 lg:px-8">
            <div
                v-if="page.props.flash?.success"
                class="rounded-xl border border-teal/30 bg-teal-mist px-4 py-3 text-sm text-teal-dark"
            >
                {{ page.props.flash.success }}
            </div>

            <section class="vx-card overflow-hidden">
                <div class="border-b border-navy/8 bg-gradient-to-br from-ivory via-white to-teal-mist/40 px-6 py-6 sm:px-8">
                    <p class="text-xs font-semibold uppercase tracking-[0.16em] text-gold-muted">
                        {{ t('admin.batches.batch') }}
                    </p>
                    <p class="mt-3 font-display text-2xl font-semibold text-navy sm:text-3xl">{{ batch.name }}</p>
                </div>

                <dl class="grid gap-px bg-navy/5 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="bg-white px-6 py-5">
                        <dt class="text-xs uppercase tracking-[0.12em] text-navy-muted">{{ t('admin.batches.learners') }}</dt>
                        <dd class="mt-2 font-semibold text-navy"><span dir="ltr">{{ batch.students }}</span></dd>
                    </div>
                    <div class="bg-white px-6 py-5">
                        <dt class="text-xs uppercase tracking-[0.12em] text-navy-muted">{{ t('admin.batches.certificates') }}</dt>
                        <dd class="mt-2 font-semibold text-navy"><span dir="ltr">{{ batch.certificates }}</span></dd>
                    </div>
                    <div class="bg-white px-6 py-5">
                        <dt class="text-xs uppercase tracking-[0.12em] text-navy-muted">{{ t('admin.batches.courses') }}</dt>
                        <dd class="mt-2 font-semibold text-navy"><span dir="ltr">{{ courses.length }}</span></dd>
                    </div>
                    <div class="bg-white px-6 py-5">
                        <dt class="text-xs uppercase tracking-[0.12em] text-navy-muted">{{ t('admin.batches.created') }}</dt>
                        <dd class="mt-2 font-semibold text-navy"><span dir="ltr">{{ batch.created_at || '—' }}</span></dd>
                    </div>
                </dl>
            </section>

            <section class="vx-card overflow-hidden">
                <div class="border-b border-navy/8 px-5 py-4 sm:px-6">
                    <h3 class="font-display text-xl font-semibold text-navy">{{ t('admin.batches.courses') }}</h3>
                    <p class="mt-1 text-sm text-navy-muted">{{ t('admin.batches.show.courses_lead') }}</p>
                </div>

                <div v-if="!courses.length" class="px-5 py-10 text-sm text-navy-muted sm:px-6">
                    {{ t('admin.batches.show.courses_empty') }}
                </div>

                <div v-else-if="viewMode === 'cards'" class="grid gap-4 p-5 sm:grid-cols-2 xl:grid-cols-3 sm:p-6">
                    <article
                        v-for="course in courses"
                        :key="course.id"
                        class="vx-card vx-card-hover flex flex-col p-5 text-start"
                    >
                        <p class="font-display text-lg font-semibold text-navy">{{ course.title }}</p>
                        <p class="mt-2 inline-flex w-fit rounded-full bg-navy/[0.06] px-2.5 py-1 text-[0.65rem] font-semibold uppercase tracking-[0.12em] text-navy">
                            {{ course.status }}
                        </p>
                        <div class="mt-auto border-t border-navy/8 pt-4">
                            <AppButton
                                :href="route('admin.batches.attendance', batch.id)"
                                variant="soft"
                                size="sm"
                            >
                                {{ t('attendance.admin.title') }}
                            </AppButton>
                        </div>
                    </article>
                </div>

                <div v-else class="overflow-x-auto">
                    <table class="min-w-full text-start text-sm">
                        <thead class="border-b border-navy/10 bg-ivory/90">
                            <tr>
                                <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted sm:px-6">
                                    {{ t('admin.batches.course') }}
                                </th>
                                <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted sm:px-6">
                                    {{ t('applicants.action') }}
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-navy/8">
                            <tr
                                v-for="course in courses"
                                :key="course.id"
                                class="transition hover:bg-teal-mist/30"
                            >
                                <td class="px-5 py-4 text-start sm:px-6">
                                    <p class="font-semibold text-navy">{{ course.title }}</p>
                                    <p class="mt-0.5 text-xs text-navy-muted">{{ course.status }}</p>
                                </td>
                                <td class="px-5 py-4 text-start sm:px-6">
                                    <AppButton
                                        :href="route('admin.batches.attendance', batch.id)"
                                        variant="soft"
                                        size="sm"
                                    >
                                        {{ t('attendance.admin.title') }}
                                    </AppButton>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </PortalLayout>
</template>
