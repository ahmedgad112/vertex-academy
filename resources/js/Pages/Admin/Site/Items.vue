<script setup>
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

const destroyItem = (item) => {
    if (!confirm(`Delete "${item.title}"?`)) {
        return;
    }
    router.delete(route('admin.site.items.destroy', item.id), { preserveScroll: true });
};
</script>

<template>
    <Head :title="`${section.label} · ${t('portal.admin')}`" />

    <PortalLayout portal="admin" :title="t('portal.admin')" :links="links">
        <template #header>
            <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <Link :href="route('admin.site.index')" class="eyebrow">
                        <span aria-hidden="true" class="inline-block rtl:rotate-180">←</span> {{ t('portal.site') }}
                    </Link>
                    <h2 class="mt-1 font-display text-3xl font-semibold text-vx-ink">{{ section.label }}</h2>
                    <p class="mt-1 text-sm text-vx-muted">{{ section.description }}</p>
                </div>
                <Link v-if="!section.retired" :href="route('admin.site.items.create', section.value)" class="vx-btn vx-btn-primary">Add new</Link>
            </div>
        </template>

        <div class="px-4 py-8 sm:px-6 lg:px-8">
            <div v-if="page.props.flash?.success" class="vx-card mb-5 border-vx-accent/40 px-4 py-3 text-sm text-vx-ink">
                {{ page.props.flash.success }}
            </div>

            <p v-if="section.retired" class="vx-card mb-5 p-4 text-sm text-vx-muted">
                This section moved to the schools and programs tables. These rows are kept for the divisions and waves that hang under them and can no longer be edited here.
            </p>

            <p v-if="!items.length" class="vx-card p-6 text-sm text-vx-muted">Nothing here yet. Use “Add new” to create the first item.</p>

            <ul v-else class="space-y-3">
                <li v-for="item in items" :key="item.id" class="vx-card flex items-center gap-4 p-4">
                    <div class="flex h-16 w-16 shrink-0 items-center justify-center overflow-hidden rounded-lg vx-logo-tile ring-1 ring-vx-line/20">
                        <img v-if="item.image_url" :src="item.image_url" :alt="item.title" class="h-full w-full object-contain" />
                        <span v-else class="font-mono text-[0.6rem] text-vx-muted">No image</span>
                    </div>

                    <div class="min-w-0 flex-1">
                        <p class="truncate font-display text-lg font-medium text-vx-ink">{{ item.title }}</p>
                        <p v-if="item.title_ar" class="truncate text-sm text-vx-muted" dir="rtl">{{ item.title_ar }}</p>
                        <div class="mt-1 flex flex-wrap items-center gap-2 text-xs text-vx-muted">
                            <span v-if="item.parent_title" class="rounded-full border border-vx-line/40 px-2 py-0.5">
                                {{ section.parent_label }}: {{ item.parent_title }}
                            </span>
                            <span class="font-mono">#{{ item.sort_order }}</span>
                            <span
                                class="rounded-full px-2 py-0.5 font-semibold"
                                :class="item.is_published ? 'bg-vx-accent/20 text-vx-accent' : 'bg-vx-elevated text-vx-muted'"
                            >
                                {{ item.is_published ? 'Published' : 'Hidden' }}
                            </span>
                        </div>
                    </div>

                    <div v-if="!section.retired" class="flex shrink-0 gap-4">
                        <Link :href="route('admin.site.items.edit', item.id)" class="text-xs font-semibold uppercase tracking-[0.12em] text-vx-accent">
                            Edit
                        </Link>
                        <button type="button" class="text-xs font-semibold uppercase tracking-[0.12em] text-red-500" @click="destroyItem(item)">
                            Delete
                        </button>
                    </div>
                </li>
            </ul>
        </div>
    </PortalLayout>
</template>
