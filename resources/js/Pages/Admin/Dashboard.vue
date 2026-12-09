<script setup>
import AppButton from '@/Components/AppButton.vue';
import PortalLayout from '@/Layouts/PortalLayout.vue';
import { useAdminLinks } from '@/Composables/useAdminLinks';
import { useLang } from '@/Composables/useLang';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    stats: { type: Object, required: true },
    flow: { type: Array, default: () => [] },
    recentActivity: { type: Array, default: () => [] },
    quickLinks: { type: Array, default: () => [] },
    recentEnrollments: { type: Array, default: () => [] },
    site: { type: Object, default: () => ({ published: 0, hidden: 0, faq: 0, href: null }) },
});

const page = usePage();
const { t, locale } = useLang();
const { links } = useAdminLinks();

const ACTIVITY_PREVIEW = 6;

const firstName = computed(() => String(page.props.auth?.user?.name ?? '').split(' ')[0]);

const today = computed(() =>
    new Intl.DateTimeFormat(locale?.value === 'ar' ? 'ar-EG' : 'en-GB', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }).format(new Date()),
);

const canSeeActivityLog = computed(() => links.value.some((item) => String(item.match || '').includes('activity-logs')));

/** Heroicons-style outline paths keyed by stat / link. */
const ICONS = {
    learners: 'M15 19.1a9.4 9.4 0 003.7.8 3.7 3.7 0 00.5-7.4M15 19.1v-.1a6 6 0 00-12 0v.1A11.9 11.9 0 009 21a11.9 11.9 0 006-1.9zM12 6.4a3.4 3.4 0 11-6.8 0 3.4 3.4 0 016.8 0zm8.3 2.2a2.6 2.6 0 11-5.3 0 2.6 2.6 0 015.3 0z',
    courses: 'M12 6.04A8.97 8.97 0 006 3.75c-1.05 0-2.06.18-3 .51v14.25A9 9 0 016 18c2.3 0 4.4.87 6 2.29m0-14.25a8.97 8.97 0 016-2.29c1.05 0 2.06.18 3 .51v14.25A9 9 0 0018 18a8.97 8.97 0 00-6 2.29m0-14.25v14.25',
    batches: 'M6 6.88A2.25 2.25 0 018.25 4.6h7.5A2.25 2.25 0 0118 6.88M6 6.88v10.24M6 6.88h12m0 0v10.24M3.75 9.75h16.5v8.25A2.25 2.25 0 0118 20.25H6A2.25 2.25 0 013.75 18V9.75z',
    revenue: 'M2.25 18.75a60 60 0 0115.8 2.1c.73.2 1.45-.34 1.45-1.1V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.38c0-.62.5-1.12 1.13-1.12H20.25M2.25 6v9m18-10.5v.75c0 .41.34.75.75.75h.75m-1.5-1.5h.38c.62 0 1.12.5 1.12 1.13v9.74c0 .62-.5 1.13-1.12 1.13h-.38m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75m0 0h-.38a1.13 1.13 0 01-1.12-1.12V15m1.5 1.5v-.75A.75.75 0 003 15h-.75M15 10.5a3 3 0 11-6 0 3 3 0 016 0z',
    certificates: 'M9 12.75L11.25 15 15 9.75M21 12c0 1.27-.63 2.39-1.59 3.07a3.75 3.75 0 01-1.06 3.28 3.75 3.75 0 01-3.28 1.06A3.74 3.74 0 0112 21a3.74 3.74 0 01-3.07-1.59 3.75 3.75 0 01-3.28-1.06 3.75 3.75 0 01-1.06-3.28A3.74 3.74 0 013 12c0-1.27.63-2.39 1.59-3.07a3.75 3.75 0 011.06-3.28 3.75 3.75 0 013.28-1.06A3.74 3.74 0 0112 3c1.27 0 2.39.63 3.07 1.59a3.75 3.75 0 013.28 1.06 3.75 3.75 0 011.06 3.28A3.74 3.74 0 0121 12z',
    attendance: 'M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5m-9-6h.01M12 15h.01M12 17.25h.01M9.75 15h.01M9.75 17.25h.01M7.5 15h.01M7.5 17.25h.01M14.25 15h.01M14.25 17.25h.01M16.5 15h.01',
    finances: 'M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5z',
    reports: 'M3 13.13C3 12.5 3.5 12 4.13 12h2.25c.62 0 1.12.5 1.12 1.13v6.75C7.5 20.5 7 21 6.38 21H4.13C3.5 21 3 20.5 3 19.88v-6.75zM9.75 8.63c0-.63.5-1.13 1.13-1.13h2.25c.62 0 1.12.5 1.12 1.13v11.25c0 .62-.5 1.12-1.12 1.12h-2.25c-.63 0-1.13-.5-1.13-1.12V8.63zM16.5 4.13c0-.63.5-1.13 1.13-1.13h2.25C20.5 3 21 3.5 21 4.13v15.75c0 .62-.5 1.12-1.12 1.12h-2.25c-.63 0-1.13-.5-1.13-1.12V4.13z',
    site: 'M12 21a9 9 0 008.72-6.75M12 21a9 9 0 01-8.72-6.75M12 21c2.49 0 4.5-4.03 4.5-9S14.49 3 12 3m0 18c-2.49 0-4.5-4.03-4.5-9S9.51 3 12 3m0 0a9 9 0 018.42 5.84M12 3a9 9 0 00-8.42 5.84m16.84 0A11.95 11.95 0 0112 10.5c-2.99 0-5.73-1.1-7.83-2.91m16.25 0A8.96 8.96 0 0121 12c0 .78-.1 1.53-.28 2.25m0 0A17.92 17.92 0 0112 16.5a17.9 17.9 0 01-8.72-2.25m0 0A9.02 9.02 0 013 12c0-1.6.42-3.11 1.16-4.42',
};
ICONS.enrollments = ICONS.courses;
ICONS.payments = ICONS.finances;

const statCards = computed(() => [
    {
        key: 'learners',
        label: t('admin.overview.stats.learners'),
        value: props.stats.learners,
        sub: t('admin.overview.stats.enrollments_sub', { count: props.stats.enrollments ?? 0 }),
        href: route('admin.learners.index'),
        tone: 'teal',
    },
    {
        key: 'courses',
        label: t('admin.overview.stats.courses'),
        value: props.stats.courses,
        sub: t('admin.overview.stats.courses_sub', { published: props.stats.published_courses ?? 0, free: props.stats.free_courses ?? 0, paid: props.stats.paid_courses ?? 0 }),
        href: route('admin.courses.index'),
        tone: 'gold',
    },
    {
        key: 'revenue',
        label: t('admin.overview.stats.revenue'),
        value: props.stats.revenue_label,
        sub: t('admin.overview.stats.revenue_sub', { paid: props.stats.paid_enrollments ?? 0, pending: props.stats.pending_payments ?? 0 }),
        href: route('admin.finances.index'),
        tone: 'navy',
        small: true,
    },
    {
        key: 'batches',
        label: t('admin.overview.stats.batches'),
        value: props.stats.batches,
        sub: null,
        href: route('admin.batches.index'),
        tone: 'teal',
    },
    {
        key: 'certificates',
        label: t('admin.overview.stats.certificates'),
        value: props.stats.certificates,
        sub: null,
        href: route('admin.certificates.index'),
        tone: 'gold',
    },
    {
        key: 'attendance',
        label: t('admin.overview.stats.attendance_rate'),
        value: props.stats.attendance_rate_label,
        sub: `${props.stats.attendance_attended} / ${props.stats.attendance_total}`,
        progress: Math.min(100, Number(props.stats.attendance_rate) || 0),
        href: null,
        tone: 'navy',
    },
]);

const TONES = {
    teal: 'bg-teal-mist text-teal-dark',
    gold: 'bg-gold/15 text-gold-muted',
    navy: 'bg-navy/[0.07] text-navy',
};

const STATUS_TONES = {
    pending_payment: 'bg-gold/15 text-gold-muted',
    active: 'bg-teal-mist text-teal-dark',
    completed: 'bg-navy/[0.07] text-navy',
    cancelled: 'bg-red-500/10 text-red-600',
};
</script>

<template>
    <Head :title="`${t('admin.overview.title')} · ${t('portal.admin')}`" />

    <PortalLayout portal="admin" :title="t('portal.admin')" :links="links">
        <template #header>
            <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div class="min-w-0 text-start">
                    <p class="text-xs font-semibold uppercase tracking-[0.2em] text-gold-muted rtl:tracking-normal">{{ today }}</p>
                    <h2 class="mt-1 font-display text-3xl font-semibold tracking-tight text-navy sm:text-4xl">
                        {{ firstName ? t('admin.overview.welcome', { name: firstName }) : t('admin.overview.title') }}
                    </h2>
                    <p class="mt-2 max-w-2xl text-sm leading-relaxed text-navy-muted">{{ t('admin.overview.lead') }}</p>
                </div>
                <div class="flex shrink-0 flex-wrap gap-2">
                    <AppButton :href="site.href || route('admin.site.index')" variant="outline" size="sm">
                        {{ t('admin.overview.manage_site') }}
                    </AppButton>
                    <AppButton :href="route('admin.courses.create')" size="sm">
                        {{ t('admin.dashboard.add_course') }}
                    </AppButton>
                </div>
            </div>
        </template>

        <div class="space-y-6 px-4 py-8 sm:px-6 lg:px-8">
            <!-- Key stats -->
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                <component
                    :is="card.href ? Link : 'article'"
                    v-for="card in statCards"
                    :key="card.key"
                    :href="card.href || undefined"
                    class="vx-card group relative overflow-hidden p-5 text-start"
                    :class="card.href ? 'vx-card-hover' : ''"
                >
                    <div class="flex items-start justify-between gap-3">
                        <p class="text-xs font-semibold uppercase tracking-[0.14em] text-navy-muted rtl:tracking-normal">{{ card.label }}</p>
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl" :class="TONES[card.tone]">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" :d="ICONS[card.key]" />
                            </svg>
                        </span>
                    </div>
                    <p class="mt-2 font-display font-semibold text-navy" :class="card.small ? 'text-3xl' : 'text-4xl'" dir="ltr">{{ card.value }}</p>
                    <div v-if="card.progress !== undefined" class="mt-3 h-1.5 overflow-hidden rounded-full bg-navy/[0.07]">
                        <div class="h-full rounded-full bg-teal" :style="{ width: `${card.progress}%` }" />
                    </div>
                    <p v-if="card.sub" class="mt-2 text-xs text-navy-muted">{{ card.sub }}</p>
                </component>
            </div>

            <!-- Academy flow -->
            <section class="vx-card overflow-hidden text-start">
                <div class="border-b border-navy/8 px-5 py-4 sm:px-6">
                    <h3 class="font-display text-xl font-semibold text-navy">{{ t('admin.overview.flow_title') }}</h3>
                    <p class="mt-1 text-sm text-navy-muted">{{ t('admin.overview.flow_lead') }}</p>
                </div>

                <ol class="grid grid-cols-2 gap-3 p-5 sm:grid-cols-3 sm:p-6 lg:grid-cols-6">
                    <li v-for="(node, index) in flow" :key="node.key" class="relative">
                        <Link
                            :href="node.href"
                            class="group flex h-full flex-col rounded-2xl border border-navy/10 p-4 transition hover:border-teal/40 hover:bg-teal-mist/30"
                        >
                            <span class="flex items-center gap-2">
                                <span class="flex h-6 w-6 items-center justify-center rounded-full bg-gold/20 font-mono text-[0.65rem] font-bold text-gold-muted">{{ index + 1 }}</span>
                                <span class="text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted rtl:tracking-normal">{{ node.label }}</span>
                            </span>
                            <span class="mt-3 font-display text-3xl font-semibold text-navy group-hover:text-teal-dark" dir="ltr">{{ node.count }}</span>
                            <span class="mt-auto pt-2 text-xs font-semibold text-teal-dark opacity-0 transition group-hover:opacity-100">{{ t('admin.overview.flow_open') }}</span>
                        </Link>
                    </li>
                </ol>
            </section>

            <div class="grid gap-6 lg:grid-cols-3">
                <div class="space-y-6 lg:col-span-2">
                    <!-- Latest enrollments -->
                    <section class="vx-card overflow-hidden text-start">
                        <div class="flex items-center justify-between gap-3 border-b border-navy/8 px-5 py-4 sm:px-6">
                            <h3 class="font-display text-xl font-semibold text-navy">{{ t('admin.overview.enrollments_title') }}</h3>
                            <AppButton :href="route('admin.users.applicants')" variant="soft" size="sm">{{ t('admin.overview.activity_all') }}</AppButton>
                        </div>
                        <p v-if="!recentEnrollments.length" class="px-5 py-10 text-sm text-navy-muted sm:px-6">{{ t('admin.overview.enrollments_empty') }}</p>
                        <ul v-else class="divide-y divide-navy/8">
                            <li v-for="enrollment in recentEnrollments" :key="enrollment.id" class="flex items-center gap-4 px-5 py-3.5 sm:px-6">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-navy/[0.06] font-display text-sm font-semibold text-navy">
                                    {{ enrollment.learner.charAt(0).toUpperCase() }}
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-semibold text-navy">{{ enrollment.learner }}</p>
                                    <p class="truncate text-xs text-navy-muted" dir="auto">{{ enrollment.course }}</p>
                                </div>
                                <div class="shrink-0 text-end">
                                    <span class="inline-block rounded-full px-2.5 py-0.5 text-[0.65rem] font-semibold" :class="STATUS_TONES[enrollment.status_value] || STATUS_TONES.completed">
                                        {{ enrollment.status }}
                                    </span>
                                    <p class="mt-1 text-[0.7rem] text-navy-muted">
                                        <span v-if="enrollment.amount_label" dir="ltr">{{ enrollment.amount_label }} · </span>{{ enrollment.created_at_human }}
                                    </p>
                                </div>
                            </li>
                        </ul>
                    </section>

                    <!-- Recent activity -->
                    <section class="vx-card overflow-hidden text-start">
                        <div class="flex items-center justify-between gap-3 border-b border-navy/8 px-5 py-4 sm:px-6">
                            <div class="min-w-0">
                                <h3 class="font-display text-xl font-semibold text-navy">{{ t('admin.overview.activity_title') }}</h3>
                                <p class="mt-1 text-sm text-navy-muted">{{ t('admin.overview.activity_lead') }}</p>
                            </div>
                            <AppButton v-if="canSeeActivityLog" :href="route('admin.activity-logs.index')" variant="soft" size="sm">
                                {{ t('admin.overview.activity_all') }}
                            </AppButton>
                        </div>
                        <p v-if="!recentActivity.length" class="px-5 py-10 text-sm text-navy-muted sm:px-6">{{ t('admin.overview.activity_empty') }}</p>
                        <ol v-else class="relative px-5 py-4 sm:px-6">
                            <li v-for="log in recentActivity.slice(0, ACTIVITY_PREVIEW)" :key="log.id" class="relative flex gap-4 pb-5 last:pb-0">
                                <span class="relative mt-1.5 flex h-2.5 w-2.5 shrink-0 rounded-full bg-teal ring-4 ring-teal-mist" />
                                <div class="min-w-0">
                                    <p class="text-sm font-medium text-navy">{{ log.action_label }}</p>
                                    <p v-if="log.target_label" class="mt-0.5 truncate text-xs text-navy-muted">{{ log.target_label }}</p>
                                    <p class="mt-0.5 text-xs text-navy-muted">{{ log.actor }} · <span dir="ltr">{{ log.created_at_human || '—' }}</span></p>
                                </div>
                            </li>
                        </ol>
                    </section>
                </div>

                <div class="space-y-6">
                    <!-- Website content -->
                    <section class="vx-card overflow-hidden text-start">
                        <div class="flex items-center gap-3 border-b border-navy/8 px-5 py-4">
                            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-teal-mist text-teal-dark">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" :d="ICONS.site" /></svg>
                            </span>
                            <h3 class="font-display text-xl font-semibold text-navy">{{ t('admin.overview.site_title') }}</h3>
                        </div>
                        <dl class="grid grid-cols-3 divide-x divide-navy/8 rtl:divide-x-reverse">
                            <div class="px-3 py-4 text-center">
                                <dt class="text-[0.65rem] font-semibold uppercase tracking-[0.1em] text-navy-muted rtl:tracking-normal">{{ t('admin.overview.site_published') }}</dt>
                                <dd class="mt-1 font-display text-2xl font-semibold text-teal-dark">{{ site.published }}</dd>
                            </div>
                            <div class="px-3 py-4 text-center">
                                <dt class="text-[0.65rem] font-semibold uppercase tracking-[0.1em] text-navy-muted rtl:tracking-normal">{{ t('admin.overview.site_hidden') }}</dt>
                                <dd class="mt-1 font-display text-2xl font-semibold text-navy-muted">{{ site.hidden }}</dd>
                            </div>
                            <div class="px-3 py-4 text-center">
                                <dt class="text-[0.65rem] font-semibold uppercase tracking-[0.1em] text-navy-muted rtl:tracking-normal">{{ t('admin.overview.site_faq') }}</dt>
                                <dd class="mt-1 font-display text-2xl font-semibold text-gold-muted">{{ site.faq }}</dd>
                            </div>
                        </dl>
                        <div class="flex gap-2 border-t border-navy/8 p-4">
                            <AppButton :href="site.href || route('admin.site.index')" size="sm" class="flex-1 justify-center">{{ t('admin.overview.manage_site') }}</AppButton>
                            <a
                                :href="route('home')"
                                target="_blank"
                                rel="noopener"
                                class="inline-flex items-center justify-center rounded-xl border border-navy/15 px-3 text-sm font-semibold text-navy transition hover:border-teal/40 hover:text-teal-dark"
                            >
                                {{ t('admin.site.view_on_site') }} ↗
                            </a>
                        </div>
                    </section>

                    <!-- Quick links -->
                    <section class="vx-card overflow-hidden text-start">
                        <h3 class="border-b border-navy/8 px-5 py-4 font-display text-xl font-semibold text-navy">{{ t('admin.overview.quick_links') }}</h3>
                        <div class="grid grid-cols-2 gap-2 p-3">
                            <Link
                                v-for="link in quickLinks"
                                :key="link.key"
                                :href="link.href"
                                class="flex flex-col items-start gap-2 rounded-xl p-3 text-sm font-semibold text-navy transition hover:bg-teal-mist/40 hover:text-teal-dark"
                            >
                                <svg class="h-5 w-5 text-gold-muted" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" :d="ICONS[link.key] || ICONS.reports" />
                                </svg>
                                {{ link.label }}
                            </Link>
                        </div>
                    </section>
                </div>
            </div>
        </div>
    </PortalLayout>
</template>
