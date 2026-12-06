<script setup>
import AppButton from '@/Components/AppButton.vue';
import PortalLayout from '@/Layouts/PortalLayout.vue';
import { useAdminLinks } from '@/Composables/useAdminLinks';
import { useLang } from '@/Composables/useLang';
import { Head } from '@inertiajs/vue3';

defineProps({
    stats: Object,
    recentCourses: Array,
});

const { t } = useLang();

const { links } = useAdminLinks();

const money = (cents) => `${t('admin.finances.currency_symbol')} ${(Number(cents || 0) / 100).toFixed(2)}`;
</script>

<template>
    <Head :title="t('portal.admin')" />

    <PortalLayout portal="admin" :title="t('portal.admin')" :links="links">
        <template #header>
            <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div class="min-w-0">
                    <p class="text-xs font-semibold uppercase tracking-[0.2em] text-gold-muted rtl:tracking-normal">
                        {{ t('admin.dashboard.eyebrow') }}
                    </p>
                    <h2 class="mt-1 font-display text-3xl font-semibold tracking-tight text-navy sm:text-4xl">
                        {{ t('admin.dashboard.title') }}
                    </h2>
                </div>
                <AppButton :href="route('admin.courses.create')" size="sm" class="shrink-0">
                    {{ t('admin.dashboard.add_course') }}
                </AppButton>
            </div>
        </template>

        <div class="space-y-5 px-4 py-8 sm:px-6 lg:px-8">
            <!-- Primary stat cards -->
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <article class="vx-card vx-card-hover p-5">
                    <p class="text-xs font-semibold uppercase tracking-[0.16em] text-navy-muted">
                        {{ t('admin.dashboard.learners') }}
                    </p>
                    <p class="mt-3 font-display text-4xl font-semibold text-navy">{{ stats.students }}</p>
                </article>
                <article class="vx-card vx-card-hover p-5">
                    <p class="text-xs font-semibold uppercase tracking-[0.16em] text-navy-muted">
                        {{ t('admin.dashboard.courses') }}
                    </p>
                    <p class="mt-3 font-display text-4xl font-semibold text-navy">{{ stats.courses }}</p>
                </article>
                <article class="vx-card vx-card-hover p-5">
                    <p class="text-xs font-semibold uppercase tracking-[0.16em] text-navy-muted">
                        {{ t('admin.dashboard.active_enrollments') }}
                    </p>
                    <p class="mt-3 font-display text-4xl font-semibold text-navy">{{ stats.active_enrollments }}</p>
                </article>
                <article class="vx-card vx-card-hover p-5">
                    <p class="text-xs font-semibold uppercase tracking-[0.16em] text-navy-muted">
                        {{ t('admin.dashboard.revenue') }}
                    </p>
                    <p class="mt-3 font-display text-3xl font-semibold text-navy" dir="ltr">
                        {{ money(stats.revenue_cents) }}
                    </p>
                </article>
            </div>

            <!-- Course type breakdown -->
            <div class="grid gap-4 md:grid-cols-3">
                <article class="vx-card p-5">
                    <p class="text-[0.65rem] font-semibold uppercase tracking-[0.16em] text-teal">
                        {{ t('course.type.free') }}
                    </p>
                    <p class="mt-3 font-display text-3xl font-semibold text-navy">{{ stats.free_courses }}</p>
                </article>
                <article class="vx-card p-5">
                    <p class="text-[0.65rem] font-semibold uppercase tracking-[0.16em] text-teal">
                        {{ t('course.type.short') }}
                    </p>
                    <p class="mt-3 font-display text-3xl font-semibold text-navy">{{ stats.short_courses }}</p>
                </article>
                <article class="vx-card p-5">
                    <p class="text-[0.65rem] font-semibold uppercase tracking-[0.16em] text-teal">
                        {{ t('course.type.paid') }}
                    </p>
                    <p class="mt-3 font-display text-3xl font-semibold text-navy">{{ stats.paid_courses }}</p>
                </article>
            </div>

            <!-- Recent Courses -->
            <section class="vx-card overflow-hidden">
                <div class="flex items-center justify-between border-b border-navy/8 px-5 py-4 sm:px-6">
                    <h3 class="font-display text-xl font-semibold tracking-tight text-navy">
                        {{ t('admin.dashboard.recent_courses') }}
                    </h3>
                    <AppButton :href="route('admin.courses.index')" variant="soft" size="sm">
                        {{ t('admin.dashboard.view_all') }}
                    </AppButton>
                </div>
                <div v-if="!recentCourses?.length" class="px-5 py-10 text-sm text-navy-muted sm:px-6">
                    {{ t('admin.dashboard.no_courses') }}
                </div>
                <div v-else class="divide-y divide-navy/8">
                    <div
                        v-for="course in recentCourses"
                        :key="course.id"
                        class="flex items-center justify-between gap-4 px-5 py-4 transition hover:bg-teal-mist/30 sm:px-6"
                    >
                        <div class="min-w-0">
                            <p class="font-medium text-navy">{{ course.title }}</p>
                            <p class="mt-0.5 text-xs text-navy-muted">
                                {{ course.type_label }} · {{ course.status_label }} · {{ course.price_label }}
                            </p>
                        </div>
                        <AppButton :href="route('admin.courses.edit', course.id)" variant="soft" size="sm" class="shrink-0">
                            {{ t('admin.dashboard.edit') }}
                        </AppButton>
                    </div>
                </div>
            </section>
        </div>
    </PortalLayout>
</template>
