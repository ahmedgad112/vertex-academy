<script setup>
import { askConfirm } from '@/Composables/useConfirm';
import AppButton from '@/Components/AppButton.vue';
import PortalLayout from '@/Layouts/PortalLayout.vue';
import { useAdminLinks } from '@/Composables/useAdminLinks';
import { useLang } from '@/Composables/useLang';
import { Head, Link, router, usePage } from '@inertiajs/vue3';

const props = defineProps({
    section: Object,
    items: Array,
});

const page = usePage();
const { t } = useLang();
const { links } = useAdminLinks();

const destroyItem = async (item) => {
    if (!await askConfirm(t('admin.site.delete_confirm', { title: item.title }))) {
        return;
    }
    router.delete(route('admin.site.items.destroy', item.id), { preserveScroll: true });
};

const toggleItem = (item) => {
    router.patch(route('admin.site.items.toggle', item.id), {}, { preserveScroll: true });
};

const moveItem = (item, direction) => {
    router.patch(route('admin.site.items.move', item.id), { direction }, { preserveScroll: true });
};
</script>

<template>
    <Head :title="`${section.label} · ${t('portal.admin')}`" />

    <PortalLayout portal="admin" :title="t('portal.admin')" :links="links">
        <template #header>
            <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div class="min-w-0">
                    <Link
                        :href="route('admin.site.index')"
                        class="inline-flex items-center gap-1 text-xs font-semibold uppercase tracking-[0.14em] text-gold-muted transition hover:text-navy rtl:tracking-normal"
                    >
                        <span aria-hidden="true" class="inline-block rtl:rotate-180">←</span>
                        {{ t('portal.site') }}
                    </Link>
                    <h2 class="mt-1 font-display text-3xl font-semibold tracking-tight text-navy sm:text-4xl">
                        {{ section.label }}
                    </h2>
                    <p v-if="section.description" class="mt-2 max-w-2xl text-sm leading-relaxed text-navy-muted">
                        {{ section.description }}
                    </p>
                </div>
                <div class="flex shrink-0 flex-wrap gap-2">
                    <a
                        v-if="section.page_url"
                        :href="section.page_url"
                        target="_blank"
                        rel="noopener"
                        class="inline-flex items-center gap-1 rounded-xl border border-navy/15 px-4 py-2.5 text-sm font-semibold text-navy transition hover:border-teal/40 hover:text-teal-dark"
                    >
                        {{ t('admin.site.view_on_site') }} ↗
                    </a>
                    <AppButton
                        v-if="!section.retired"
                        :href="route('admin.site.items.create', section.value)"
                        variant="primary"
                    >
                        + {{ t('admin.site.add_new') }}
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

            <div
                v-if="section.retired"
                class="vx-card px-5 py-4 text-sm text-navy-muted sm:px-6"
            >
                {{ t('admin.site.retired_notice') }}
            </div>

            <div
                v-if="!items.length"
                class="vx-card px-5 py-14 text-center text-sm text-navy-muted sm:px-6"
            >
                {{ t('admin.site.empty') }}
            </div>

            <div v-else class="vx-card overflow-hidden">
                <ul class="divide-y divide-navy/8">
                    <li
                        v-for="(item, index) in items"
                        :key="item.id"
                        class="flex flex-wrap items-center gap-4 p-4 transition hover:bg-ivory/60 sm:flex-nowrap sm:p-5"
                        :class="item.is_published ? '' : 'opacity-60'"
                    >
                        <!-- Order -->
                        <div v-if="!section.retired" class="flex shrink-0 flex-col gap-1">
                            <button
                                type="button"
                                class="flex h-7 w-7 items-center justify-center rounded-md border border-navy/10 text-navy-muted transition hover:border-teal/40 hover:text-navy disabled:opacity-30"
                                :disabled="index === 0"
                                :aria-label="t('admin.site.move_up')"
                                :title="t('admin.site.move_up')"
                                @click="moveItem(item, 'up')"
                            >
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M18 15l-6-6-6 6" /></svg>
                            </button>
                            <button
                                type="button"
                                class="flex h-7 w-7 items-center justify-center rounded-md border border-navy/10 text-navy-muted transition hover:border-teal/40 hover:text-navy disabled:opacity-30"
                                :disabled="index === items.length - 1"
                                :aria-label="t('admin.site.move_down')"
                                :title="t('admin.site.move_down')"
                                @click="moveItem(item, 'down')"
                            >
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6" /></svg>
                            </button>
                        </div>

                        <!-- Thumbnail -->
                        <div v-if="section.fields?.image" class="flex h-16 w-16 shrink-0 items-center justify-center overflow-hidden rounded-xl vx-logo-tile ring-1 ring-navy/10">
                            <img v-if="item.image_url" :src="item.image_url" :alt="item.title" class="h-full w-full object-contain" />
                            <span v-else class="font-mono text-[0.6rem] text-navy-muted">{{ t('admin.site.no_image') }}</span>
                        </div>

                        <!-- Details -->
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-display text-base font-semibold text-navy">{{ item.title }}</p>
                            <p v-if="item.title_ar" class="truncate text-sm text-navy-muted" dir="rtl">{{ item.title_ar }}</p>
                            <p v-if="item.body_excerpt" class="mt-1 line-clamp-1 text-xs text-navy-muted" dir="auto">{{ item.body_excerpt }}</p>
                            <div class="mt-1.5 flex flex-wrap items-center gap-2 text-xs text-navy-muted">
                                <span
                                    v-if="item.parent_title"
                                    class="rounded-full border border-navy/10 px-2 py-0.5"
                                >
                                    {{ section.parent_label }}: {{ item.parent_title }}
                                </span>
                                <span v-if="item.subtitle" class="rounded-full bg-gold/15 px-2 py-0.5 text-gold-muted">{{ item.subtitle }}</span>
                                <span
                                    class="rounded-full px-2.5 py-0.5 text-[0.65rem] font-semibold uppercase tracking-[0.1em]"
                                    :class="
                                        item.is_published
                                            ? 'bg-teal-mist text-teal-dark'
                                            : 'bg-navy/[0.06] text-navy-muted'
                                    "
                                >
                                    {{ item.is_published ? t('admin.site.published') : t('admin.site.hidden') }}
                                </span>
                            </div>
                        </div>

                        <!-- Actions -->
                        <div v-if="!section.retired" class="flex shrink-0 gap-2">
                            <AppButton :variant="item.is_published ? 'outline' : 'primary'" size="sm" @click="toggleItem(item)">
                                {{ item.is_published ? t('admin.site.hide') : t('admin.site.show') }}
                            </AppButton>
                            <AppButton :href="route('admin.site.items.edit', item.id)" variant="soft" size="sm">
                                {{ t('admin.dashboard.edit') }}
                            </AppButton>
                            <AppButton variant="danger" size="sm" @click="destroyItem(item)">
                                {{ t('admin.courses.delete') }}
                            </AppButton>
                        </div>
                    </li>
                </ul>
            </div>
        </div>
    </PortalLayout>
</template>
