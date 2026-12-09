<script setup>
import AppButton from '@/Components/AppButton.vue';
import PortalLayout from '@/Layouts/PortalLayout.vue';
import { useAdminLinks } from '@/Composables/useAdminLinks';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import { useLang } from '@/Composables/useLang';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    defaultFormat: { type: String, required: true },
    defaultPreview: { type: String, required: true },
    tokens: { type: Array, default: () => [] },
    batches: { type: Array, default: () => [] },
});

const page = usePage();
const { t } = useLang();
const { links } = useAdminLinks();

const form = useForm({
    default_format: props.defaultFormat,
    batches: props.batches.map((batch) => ({
        id: batch.id,
        seating_format: batch.seating_format,
        seating_next: batch.seating_next,
    })),
});

const previewTemplate = (format, batchNumber, sequence) => {
    const year = new Date().getFullYear().toString();
    let rendered = String(format || '')
        .replaceAll('{batch}', String(batchNumber))
        .replaceAll('{year}', year)
        .replaceAll('{seq}', String(sequence));

    rendered = rendered.replace(/\{seq:(\d+)\}/g, (_, width) => String(sequence).padStart(Number(width), '0'));

    return rendered || '—';
};

const defaultPreviewLive = computed(() => previewTemplate(form.default_format, 1, 1));

const batchPreview = (index, batch) => {
    const row = form.batches[index];

    return previewTemplate(row?.seating_format, batch.number, Number(row?.seating_next || 1));
};

const submit = () => {
    form.put(route('admin.site.seating.update'), { preserveScroll: true });
};
</script>

<template>
    <Head :title="`${t('admin.site.seating.title')} · ${t('portal.admin')}`" />

    <PortalLayout portal="admin" :title="t('portal.admin')" :links="links">
        <template #header>
            <div class="min-w-0">
                <Link
                    :href="route('admin.site.index')"
                    class="inline-flex items-center gap-1 text-xs font-semibold uppercase tracking-[0.14em] text-gold-muted transition hover:text-navy rtl:tracking-normal"
                >
                    <span aria-hidden="true" class="inline-block rtl:rotate-180">←</span>
                    {{ t('portal.site') }}
                </Link>
                <h2 class="mt-1 font-display text-3xl font-semibold tracking-tight text-navy sm:text-4xl">
                    {{ t('admin.site.seating.title') }}
                </h2>
                <p class="mt-2 max-w-2xl text-sm leading-relaxed text-navy-muted">{{ t('admin.site.seating.page_lead') }}</p>
            </div>
        </template>

        <div class="space-y-5 px-4 py-8 sm:px-6 lg:px-8">
            <div
                v-if="page.props.flash?.success"
                class="rounded-xl border border-teal/30 bg-teal-mist px-4 py-3 text-sm text-teal-dark"
            >
                {{ page.props.flash.success }}
            </div>

            <form class="space-y-5" @submit.prevent="submit">
                <!-- Default format card -->
                <section class="vx-card overflow-hidden">
                    <div class="border-b border-navy/8 px-5 py-5 sm:px-6">
                        <h3 class="font-display text-xl font-semibold text-navy">{{ t('admin.site.seating.default_title') }}</h3>
                        <p class="mt-1 text-sm leading-relaxed text-navy-muted">{{ t('admin.site.seating.default_lead') }}</p>
                    </div>

                    <div class="p-5 sm:p-6">
                        <div class="grid gap-4 lg:grid-cols-[1.4fr_0.8fr]">
                            <div>
                                <InputLabel for="default_format" :value="t('admin.site.seating.format_label')" />
                                <TextInput
                                    id="default_format"
                                    v-model="form.default_format"
                                    class="mt-1 block w-full font-mono"
                                    required
                                />
                                <InputError class="mt-2" :message="form.errors.default_format" />
                            </div>
                            <div class="rounded-xl border border-navy/10 bg-ivory px-4 py-3">
                                <p class="text-xs font-semibold uppercase tracking-[0.14em] text-navy-muted">
                                    {{ t('admin.site.seating.preview') }}
                                </p>
                                <p class="mt-2 font-mono text-2xl font-semibold text-navy" dir="ltr">{{ defaultPreviewLive }}</p>
                            </div>
                        </div>

                        <div class="mt-4 flex flex-wrap gap-2">
                            <span
                                v-for="token in tokens"
                                :key="token.token"
                                class="rounded-lg bg-navy/[0.05] px-2.5 py-1 font-mono text-xs text-navy"
                            >
                                {{ token.token }}
                            </span>
                        </div>
                        <p class="mt-2 text-xs text-navy-muted">{{ t('admin.site.seating.tokens_help') }}</p>
                    </div>
                </section>

                <!-- Batch overrides card -->
                <section class="vx-card overflow-hidden">
                    <div class="border-b border-navy/8 px-5 py-5 sm:px-6">
                        <h3 class="font-display text-xl font-semibold text-navy">{{ t('admin.site.seating.batches_title') }}</h3>
                        <p class="mt-1 text-sm leading-relaxed text-navy-muted">{{ t('admin.site.seating.batches_lead') }}</p>
                    </div>

                    <div v-if="!batches.length" class="px-5 py-10 text-sm text-navy-muted sm:px-6">
                        {{ t('admin.site.seating.batches_empty') }}
                    </div>

                    <div v-else class="overflow-x-auto">
                        <table class="min-w-full text-start text-sm">
                            <thead class="border-b border-navy/10 bg-ivory/90">
                                <tr>
                                    <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">
                                        {{ t('admin.site.seating.col.batch') }}
                                    </th>
                                    <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">
                                        {{ t('admin.site.seating.format_label') }}
                                    </th>
                                    <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">
                                        {{ t('admin.site.seating.next_label') }}
                                    </th>
                                    <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">
                                        {{ t('admin.site.seating.preview') }}
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-navy/8">
                                <tr v-for="(batch, index) in batches" :key="batch.id" class="transition hover:bg-ivory/60">
                                    <td class="px-5 py-4 text-start">
                                        <p class="font-medium text-navy">{{ batch.name }}</p>
                                        <p class="mt-0.5 text-xs text-navy-muted">
                                            {{ t('admin.batches.number_label', { number: batch.number }) }}
                                        </p>
                                    </td>
                                    <td class="px-5 py-4 text-start">
                                        <TextInput
                                            v-model="form.batches[index].seating_format"
                                            class="block w-full min-w-[14rem] font-mono text-sm"
                                            required
                                        />
                                        <InputError
                                            class="mt-1"
                                            :message="form.errors[`batches.${index}.seating_format`]"
                                        />
                                    </td>
                                    <td class="px-5 py-4 text-start">
                                        <TextInput
                                            v-model="form.batches[index].seating_next"
                                            type="number"
                                            min="1"
                                            class="block w-24"
                                            required
                                        />
                                        <InputError
                                            class="mt-1"
                                            :message="form.errors[`batches.${index}.seating_next`]"
                                        />
                                    </td>
                                    <td class="px-5 py-4 text-start font-mono text-sm font-semibold text-navy" dir="ltr">
                                        {{ batchPreview(index, batch) }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>

                <!-- Form actions -->
                <div class="flex items-center justify-between gap-3">
                    <AppButton :href="route('admin.site.index')" variant="outline" size="sm">
                        {{ t('admin.learners.cancel') }}
                    </AppButton>
                    <AppButton type="submit" :disabled="form.processing">
                        {{ t('admin.site.seating.save') }}
                    </AppButton>
                </div>
            </form>
        </div>
    </PortalLayout>
</template>
