<script setup>
import PortalLayout from '@/Layouts/PortalLayout.vue';
import { useAdminLinks } from '@/Composables/useAdminLinks';
import { useLang } from '@/Composables/useLang';
import { Head } from '@inertiajs/vue3';

defineProps({
    logs: { type: Array, default: () => [] },
});

const { t } = useLang();
const { links } = useAdminLinks();
</script>

<template>
    <Head :title="`${t('admin.activity.title')} · ${t('portal.admin')}`" />

    <PortalLayout portal="admin" :title="t('portal.admin')" :links="links">
        <template #header>
            <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div class="min-w-0">
                    <p class="text-xs font-semibold uppercase tracking-[0.2em] text-gold-muted rtl:tracking-normal">
                        {{ t('portal.section.management') }}
                    </p>
                    <h2 class="mt-1 font-display text-3xl font-semibold tracking-tight text-navy sm:text-4xl">
                        {{ t('admin.activity.title') }}
                    </h2>
                    <p class="mt-2 max-w-2xl text-sm leading-relaxed text-navy-muted">{{ t('admin.activity.lead') }}</p>
                </div>
            </div>
        </template>

        <div class="space-y-5 px-4 py-8 sm:px-6 lg:px-8">
            <section class="vx-card overflow-hidden">
                <div v-if="!logs.length" class="px-6 py-14 text-center text-sm text-navy-muted">
                    {{ t('admin.activity.empty') }}
                </div>

                <div v-else class="overflow-x-auto">
                    <table class="min-w-full text-start text-sm">
                        <thead class="border-b border-navy/10 bg-ivory/90">
                            <tr>
                                <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">
                                    {{ t('admin.activity.col.action') }}
                                </th>
                                <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">
                                    {{ t('admin.activity.col.actor') }}
                                </th>
                                <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">
                                    {{ t('admin.activity.col.time') }}
                                </th>
                                <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">
                                    {{ t('admin.activity.col.ip') }}
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-navy/8">
                            <tr
                                v-for="log in logs"
                                :key="log.id"
                                class="align-top transition hover:bg-teal-mist/30"
                            >
                                <td class="px-5 py-4 text-start">
                                    <p class="font-semibold text-navy">{{ log.action_label }}</p>
                                    <p v-if="log.target_label" class="mt-1 text-xs text-navy-muted">
                                        <span>{{ t('admin.activity.target') }}:</span>
                                        {{ log.target_label }}
                                        <span v-if="log.target_key" class="font-mono" dir="ltr">({{ log.target_key }})</span>
                                    </p>
                                </td>
                                <td class="px-5 py-4 text-start text-navy">{{ log.actor }}</td>
                                <td class="px-5 py-4 text-start">
                                    <time class="font-mono text-xs text-navy-muted" :datetime="log.created_at" dir="ltr">
                                        {{ log.created_at_human }}
                                    </time>
                                </td>
                                <td class="px-5 py-4 text-start font-mono text-xs text-navy-muted">
                                    <span dir="ltr">{{ log.ip_address }}</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </PortalLayout>
</template>
