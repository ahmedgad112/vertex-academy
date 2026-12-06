<script setup>
import AppButton from '@/Components/AppButton.vue';
import PortalLayout from '@/Layouts/PortalLayout.vue';
import { useAdminLinks } from '@/Composables/useAdminLinks';
import { useLang } from '@/Composables/useLang';
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    stats: { type: Object, required: true },
    flow: { type: Array, default: () => [] },
    recentActivity: { type: Array, default: () => [] },
    quickLinks: { type: Array, default: () => [] },
});

const { t } = useLang();
const { links } = useAdminLinks();
</script>

<template>
    <Head :title="`${t('admin.overview.title')} · ${t('portal.admin')}`" />

    <PortalLayout portal="admin" :title="t('portal.admin')" :links="links">
        <template #header>
            <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div class="min-w-0 text-start">
                    <p class="text-xs font-semibold uppercase tracking-[0.2em] text-gold-muted rtl:tracking-normal">
                        {{ t('admin.overview.eyebrow') }}
                    </p>
                    <h2 class="mt-1 font-display text-3xl font-semibold tracking-tight text-navy sm:text-4xl">
                        {{ t('admin.overview.title') }}
                    </h2>
                    <p class="mt-2 max-w-2xl text-sm leading-relaxed text-navy-muted">
                        {{ t('admin.overview.lead') }}
                    </p>
                </div>
                <AppButton :href="route('admin.courses.create')" size="sm" class="shrink-0">
                    {{ t('admin.dashboard.add_course') }}
                </AppButton>
            </div>
        </template>

        <div class="space-y-6 px-4 py-8 sm:px-6 lg:px-8">
            <!-- Key stats -->
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                <article class="vx-card p-5 text-start">
                    <p class="text-xs font-semibold uppercase tracking-[0.14em] text-navy-muted">
                        {{ t('admin.overview.stats.learners') }}
                    </p>
                    <p class="mt-3 font-display text-4xl font-semibold text-navy" dir="ltr">{{ stats.learners }}</p>
                </article>
                <article class="vx-card p-5 text-start">
                    <p class="text-xs font-semibold uppercase tracking-[0.14em] text-navy-muted">
                        {{ t('admin.overview.stats.courses') }}
                    </p>
                    <p class="mt-3 font-display text-4xl font-semibold text-navy" dir="ltr">{{ stats.courses }}</p>
                </article>
                <article class="vx-card p-5 text-start">
                    <p class="text-xs font-semibold uppercase tracking-[0.14em] text-navy-muted">
                        {{ t('admin.overview.stats.batches') }}
                    </p>
                    <p class="mt-3 font-display text-4xl font-semibold text-navy" dir="ltr">{{ stats.batches }}</p>
                </article>
                <article class="vx-card p-5 text-start">
                    <p class="text-xs font-semibold uppercase tracking-[0.14em] text-navy-muted">
                        {{ t('admin.overview.stats.revenue') }}
                    </p>
                    <p class="mt-3 font-display text-3xl font-semibold text-navy" dir="ltr">{{ stats.revenue_label }}</p>
                </article>
                <article class="vx-card p-5 text-start">
                    <p class="text-xs font-semibold uppercase tracking-[0.14em] text-navy-muted">
                        {{ t('admin.overview.stats.certificates') }}
                    </p>
                    <p class="mt-3 font-display text-4xl font-semibold text-navy" dir="ltr">{{ stats.certificates }}</p>
                </article>
                <article class="vx-card p-5 text-start">
                    <p class="text-xs font-semibold uppercase tracking-[0.14em] text-navy-muted">
                        {{ t('admin.overview.stats.attendance_rate') }}
                    </p>
                    <p class="mt-3 font-display text-4xl font-semibold text-navy" dir="ltr">{{ stats.attendance_rate_label }}</p>
                    <p class="mt-1 text-xs text-navy-muted" dir="ltr">
                        {{ stats.attendance_attended }} / {{ stats.attendance_total }}
                    </p>
                </article>
            </div>

            <!-- Academy flow -->
            <section class="vx-card overflow-hidden text-start">
                <div class="border-b border-navy/8 px-5 py-4 sm:px-6">
                    <h3 class="font-display text-xl font-semibold text-navy">{{ t('admin.overview.flow_title') }}</h3>
                    <p class="mt-1 text-sm text-navy-muted">{{ t('admin.overview.flow_lead') }}</p>
                </div>

                <div class="px-5 py-6 sm:px-6">
                    <div class="flex flex-col gap-3 lg:flex-row lg:flex-wrap lg:items-stretch">
                        <template v-for="(node, index) in flow" :key="node.key">
                            <Link
                                :href="node.href"
                                class="group flex min-w-0 flex-1 flex-col justify-between rounded-2xl border border-navy/10 bg-gradient-to-br from-ivory via-white to-teal-mist/25 p-4 transition hover:border-teal/40 hover:shadow-md"
                            >
                                <p class="text-xs font-semibold uppercase tracking-[0.14em] text-gold-muted">
                                    {{ node.label }}
                                </p>
                                <p class="mt-3 font-display text-3xl font-semibold text-navy group-hover:text-teal-dark" dir="ltr">
                                    {{ node.count }}
                                </p>
                                <p class="mt-2 text-xs font-semibold text-teal-dark">
                                    {{ t('admin.overview.flow_open') }}
                                </p>
                            </Link>

                            <div
                                v-if="index < flow.length - 1"
                                class="hidden items-center justify-center text-navy-muted lg:flex"
                                aria-hidden="true"
                            >
                                <span class="text-lg font-semibold rtl:rotate-180">→</span>
                            </div>
                            <div
                                v-if="index < flow.length - 1"
                                class="flex items-center justify-center text-navy-muted lg:hidden"
                                aria-hidden="true"
                            >
                                <span class="text-lg font-semibold">↓</span>
                            </div>
                        </template>
                    </div>
                </div>
            </section>

            <!-- Quick links + recent activity -->
            <div class="grid gap-6 xl:grid-cols-[0.9fr_1.1fr]">
                <section class="vx-card overflow-hidden text-start">
                    <div class="border-b border-navy/8 px-5 py-4 sm:px-6">
                        <h3 class="font-display text-xl font-semibold text-navy">{{ t('admin.overview.quick_links') }}</h3>
                    </div>
                    <div class="grid gap-3 p-5 sm:grid-cols-2 sm:p-6">
                        <AppButton
                            v-for="link in quickLinks"
                            :key="link.key"
                            :href="link.href"
                            variant="outline"
                            size="sm"
                            class="justify-start"
                        >
                            {{ link.label }}
                        </AppButton>
                    </div>
                </section>

                <section class="vx-card overflow-hidden text-start">
                    <div class="flex items-center justify-between border-b border-navy/8 px-5 py-4 sm:px-6">
                        <div>
                            <h3 class="font-display text-xl font-semibold text-navy">{{ t('admin.overview.activity_title') }}</h3>
                            <p class="mt-1 text-sm text-navy-muted">{{ t('admin.overview.activity_lead') }}</p>
                        </div>
                        <AppButton
                            v-if="links.some((item) => String(item.match || '').includes('activity-logs'))"
                            :href="route('admin.activity-logs.index')"
                            variant="soft"
                            size="sm"
                        >
                            {{ t('admin.overview.activity_all') }}
                        </AppButton>
                    </div>

                    <div v-if="!recentActivity.length" class="px-5 py-10 text-sm text-navy-muted sm:px-6">
                        {{ t('admin.overview.activity_empty') }}
                    </div>

                    <div v-else class="divide-y divide-navy/8">
                        <article
                            v-for="log in recentActivity"
                            :key="log.id"
                            class="px-5 py-4 transition hover:bg-teal-mist/30 sm:px-6"
                        >
                            <p class="font-medium text-navy">{{ log.action_label }}</p>
                            <p v-if="log.target_label" class="mt-1 text-xs text-navy-muted">{{ log.target_label }}</p>
                            <p class="mt-1 text-xs text-navy-muted">
                                {{ log.actor }}
                                ·
                                <span dir="ltr">{{ log.created_at_human || '—' }}</span>
                            </p>
                        </article>
                    </div>
                </section>
            </div>
        </div>
    </PortalLayout>
</template>
