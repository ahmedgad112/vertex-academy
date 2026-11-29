<script setup>
import PortalLayout from '@/Layouts/PortalLayout.vue';
import { useAdminLinks } from '@/Composables/useAdminLinks';
import { useLang } from '@/Composables/useLang';
import { Head, Link, usePage } from '@inertiajs/vue3';

defineProps({
    sections: Array,
});

const page = usePage();
const { t } = useLang();
const { links } = useAdminLinks();
</script>

<template>
    <Head :title="`${t('portal.site')} · ${t('portal.admin')}`" />

    <PortalLayout portal="admin" :title="t('portal.admin')" :links="links">
        <template #header>
            <p class="eyebrow">Website</p>
            <h2 class="mt-1 font-display text-3xl font-semibold text-vx-ink">{{ t('portal.site') }}</h2>
        </template>

        <div class="space-y-8 px-4 py-8 sm:px-6 lg:px-8">
            <div v-if="page.props.flash?.success" class="vx-card border-vx-accent/40 px-4 py-3 text-sm text-vx-ink">
                {{ page.props.flash.success }}
            </div>

            <Link :href="route('admin.site.texts.edit')" class="vx-card vx-card-hover block p-6">
                <p class="vx-mono-label">Texts</p>
                <h3 class="mt-2 font-display text-2xl font-medium text-vx-ink">Page texts (English &amp; Arabic)</h3>
                <p class="mt-2 text-sm text-vx-muted">
                    Hero, about us, mission &amp; vision, section titles, programs page headings, contact details.
                </p>
            </Link>

            <div>
                <p class="vx-mono-label">Sections</p>
                <div class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    <Link
                        v-for="section in sections"
                        :key="section.value"
                        :href="route('admin.site.items.index', section.value)"
                        class="vx-card vx-card-hover flex flex-col p-5"
                    >
                        <div class="flex items-start justify-between gap-3">
                            <h3 class="font-display text-xl font-medium leading-snug text-vx-ink">{{ section.label }}</h3>
                            <span class="rounded-full bg-vx-accent px-2.5 py-0.5 font-mono text-xs font-semibold text-vx-accent-ink">
                                {{ section.count }}
                            </span>
                        </div>
                        <p class="mt-2 text-xs leading-relaxed text-vx-muted">{{ section.description }}</p>
                    </Link>
                </div>
            </div>
        </div>
    </PortalLayout>
</template>
