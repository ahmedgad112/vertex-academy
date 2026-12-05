<script setup>
import PortalLayout from '@/Layouts/PortalLayout.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { useAdminLinks } from '@/Composables/useAdminLinks';
import { useLang } from '@/Composables/useLang';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
    batch: { type: Object, required: true },
});

const { links } = useAdminLinks();
const { t } = useLang();
const form = useForm({});

const destroyBatch = () => {
    form.delete(route('admin.batches.destroy', props.batch.id));
};
</script>

<template>
    <Head :title="t('admin.batches.delete_title')" />

    <PortalLayout portal="admin" :title="t('portal.admin')" :links="links">
        <template #header>
            <div>
                <Link
                    :href="route('admin.batches.index')"
                    class="text-xs font-semibold uppercase tracking-[0.2em] text-gold-muted rtl:tracking-normal"
                >
                    ← {{ t('admin.batches.title') }}
                </Link>
                <h2 class="mt-1 font-display text-3xl font-semibold text-navy">{{ t('admin.batches.delete_title') }}</h2>
            </div>
        </template>

        <div class="px-4 py-8 sm:px-6 lg:px-8">
            <div class="max-w-xl space-y-5 border border-rose-200 bg-white p-6">
                <p class="text-sm text-navy">
                    {{ t('admin.batches.delete_confirm', { name: batch.name }) }}
                </p>
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between gap-3">
                        <dt class="text-navy-muted">{{ t('admin.batches.courses') }}</dt>
                        <dd class="text-end text-navy">{{ batch.course || '—' }}</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-navy-muted">{{ t('admin.batches.students') }}</dt>
                        <dd class="text-navy">{{ batch.students }}</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-navy-muted">{{ t('admin.batches.certificates') }}</dt>
                        <dd class="text-navy">{{ batch.certificates }}</dd>
                    </div>
                </dl>
                <p class="text-sm text-rose-700">{{ t('admin.batches.delete_warning') }}</p>
                <div class="flex flex-wrap gap-3">
                    <PrimaryButton
                        class="bg-rose-700 hover:bg-rose-800 focus:bg-rose-800 active:bg-rose-900"
                        :disabled="form.processing"
                        @click="destroyBatch"
                    >
                        {{ t('admin.batches.delete_confirm_button') }}
                    </PrimaryButton>
                    <Link :href="route('admin.batches.index')" class="vx-btn vx-btn-soft">
                        {{ t('admin.batches.cancel') }}
                    </Link>
                </div>
            </div>
        </div>
    </PortalLayout>
</template>
