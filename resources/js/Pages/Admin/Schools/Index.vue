<script setup>
import { askConfirm } from '@/Composables/useConfirm';
import AppButton from '@/Components/AppButton.vue';
import PortalLayout from '@/Layouts/PortalLayout.vue';
import { useAdminLinks } from '@/Composables/useAdminLinks';
import { useLang } from '@/Composables/useLang';
import { Head, Link, router, usePage } from '@inertiajs/vue3';

defineProps({
    schools: { type: Array, default: () => [] },
    unassignedPrograms: { type: Number, default: 0 },
});

const page = usePage();
const { t } = useLang();
const { links } = useAdminLinks();

const toggle = (school) => router.patch(route('admin.schools.toggle', school.id), {}, { preserveScroll: true });
const move = (school, direction) => router.patch(route('admin.schools.move', school.id), { direction }, { preserveScroll: true });
const destroy = async (school) => {
    if (await askConfirm(t('admin.schools.delete_confirm', { title: school.title }))) {
        router.delete(route('admin.schools.destroy', school.id), { preserveScroll: true });
    }
};
</script>

<template>
    <Head :title="`${t('admin.schools.title')} · ${t('portal.admin')}`" />

    <PortalLayout portal="admin" :title="t('portal.admin')" :links="links">
        <template #header>
            <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div class="min-w-0">
                    <Link :href="route('admin.site.index')" class="inline-flex items-center gap-1 text-xs font-semibold uppercase tracking-[0.14em] text-gold-muted transition hover:text-navy rtl:tracking-normal">
                        <span aria-hidden="true" class="inline-block rtl:rotate-180">←</span>
                        {{ t('portal.site') }}
                    </Link>
                    <h2 class="mt-1 font-display text-3xl font-semibold tracking-tight text-navy sm:text-4xl">{{ t('admin.schools.title') }}</h2>
                    <p class="mt-2 max-w-2xl text-sm leading-relaxed text-navy-muted">{{ t('admin.schools.lead') }}</p>
                </div>
                <AppButton :href="route('admin.schools.create')" class="shrink-0">+ {{ t('admin.schools.add') }}</AppButton>
            </div>
        </template>

        <div class="space-y-5 px-4 py-8 sm:px-6 lg:px-8">
            <div v-if="page.props.flash?.success" class="rounded-xl border border-teal/30 bg-teal-mist px-4 py-3 text-sm text-teal-dark">
                {{ page.props.flash.success }}
            </div>

            <div v-if="!schools.length" class="vx-card px-5 py-14 text-center text-sm text-navy-muted">{{ t('admin.schools.empty') }}</div>

            <div v-else class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
                <article
                    v-for="(school, index) in schools"
                    :key="school.id"
                    class="vx-card flex flex-col overflow-hidden transition"
                    :class="school.is_published ? '' : 'opacity-60'"
                >
                    <Link :href="route('admin.schools.edit', school.id)" class="relative block aspect-[16/9] overflow-hidden bg-navy/[0.05]">
                        <img v-if="school.image_url" :src="school.image_url" :alt="school.title" class="h-full w-full object-cover transition duration-500 hover:scale-105" />
                        <span v-else class="flex h-full items-center justify-center font-mono text-xs text-navy-muted">{{ t('admin.site.no_image') }}</span>
                        <span
                            class="absolute start-3 top-3 rounded-full px-2.5 py-0.5 text-[0.65rem] font-semibold uppercase tracking-[0.1em]"
                            :class="school.is_published ? 'bg-teal-mist text-teal-dark' : 'bg-white/90 text-navy-muted'"
                        >
                            {{ school.is_published ? t('admin.site.published') : t('admin.site.hidden') }}
                        </span>
                    </Link>

                    <div class="flex flex-1 flex-col p-5">
                        <h3 class="font-display text-xl font-semibold leading-snug text-navy">{{ school.title }}</h3>
                        <p v-if="school.title_ar && school.title_ar !== school.title" class="mt-0.5 text-sm text-navy-muted" dir="rtl">{{ school.title_ar }}</p>
                        <p class="mt-3 flex gap-4 text-xs font-semibold text-navy-muted">
                            <span>{{ t('admin.schools.programs_count', { count: school.programs_count }) }}</span>
                            <span>{{ t('admin.schools.courses_count', { count: school.courses_count }) }}</span>
                        </p>

                        <div class="mt-5 flex flex-wrap items-center gap-2 border-t border-navy/8 pt-4">
                            <button type="button" class="flex h-8 w-8 items-center justify-center rounded-md border border-navy/10 text-navy-muted transition hover:text-navy disabled:opacity-30" :disabled="index === 0" :aria-label="t('admin.site.move_up')" @click="move(school, 'up')">
                                <svg class="h-4 w-4 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" /></svg>
                            </button>
                            <button type="button" class="flex h-8 w-8 items-center justify-center rounded-md border border-navy/10 text-navy-muted transition hover:text-navy disabled:opacity-30" :disabled="index === schools.length - 1" :aria-label="t('admin.site.move_down')" @click="move(school, 'down')">
                                <svg class="h-4 w-4 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" /></svg>
                            </button>
                            <span class="flex-1" />
                            <AppButton :variant="school.is_published ? 'outline' : 'primary'" size="sm" @click="toggle(school)">
                                {{ school.is_published ? t('admin.site.hide') : t('admin.site.show') }}
                            </AppButton>
                            <AppButton :href="route('admin.schools.edit', school.id)" variant="soft" size="sm">{{ t('admin.dashboard.edit') }}</AppButton>
                            <AppButton variant="danger" size="sm" @click="destroy(school)">{{ t('admin.courses.delete') }}</AppButton>
                        </div>
                    </div>
                </article>
            </div>
        </div>
    </PortalLayout>
</template>
