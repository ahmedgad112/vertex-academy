<script setup>
import AppButton from '@/Components/AppButton.vue';
import PortalLayout from '@/Layouts/PortalLayout.vue';
import { useAdminLinks } from '@/Composables/useAdminLinks';
import { useLang } from '@/Composables/useLang';
import { Head, useForm } from '@inertiajs/vue3';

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
            <div class="min-w-0">
                <AppButton :href="route('admin.batches.index')" variant="outline" size="sm">
                    {{ t('admin.batches.back') }}
                </AppButton>
                <h2 class="mt-3 font-display text-3xl font-semibold tracking-tight text-navy sm:text-4xl">
                    {{ t('admin.batches.delete_title') }}
                </h2>
            </div>
        </template>

        <div class="px-4 py-8 sm:px-6 lg:px-8">
            <div class="vx-card max-w-xl space-y-5 border-rose-200/80 p-6 sm:p-8">
                <p class="text-sm text-navy">
                    {{ t('admin.batches.delete_confirm', { name: batch.name }) }}
                </p>
                <dl class="space-y-2.5 rounded-xl bg-ivory/80 px-4 py-3 text-sm">
                    <div class="flex justify-between gap-3 text-start">
                        <dt class="text-navy-muted">{{ t('admin.batches.courses') }}</dt>
                        <dd class="text-navy">{{ batch.course || '—' }}</dd>
                    </div>
                    <div class="flex justify-between gap-3 text-start">
                        <dt class="text-navy-muted">{{ t('admin.batches.learners') }}</dt>
                        <dd class="text-navy"><span dir="ltr">{{ batch.students }}</span></dd>
                    </div>
                    <div class="flex justify-between gap-3 text-start">
                        <dt class="text-navy-muted">{{ t('admin.batches.certificates') }}</dt>
                        <dd class="text-navy"><span dir="ltr">{{ batch.certificates }}</span></dd>
                    </div>
                </dl>
                <p class="text-sm text-rose-700">{{ t('admin.batches.delete_warning') }}</p>
                <div class="flex flex-wrap gap-3 border-t border-navy/8 pt-5">
                    <AppButton
                        variant="danger"
                        :disabled="form.processing"
                        @click="destroyBatch"
                    >
                        {{ t('admin.batches.delete_confirm_button') }}
                    </AppButton>
                    <AppButton :href="route('admin.batches.index')" variant="outline">
                        {{ t('admin.batches.cancel') }}
                    </AppButton>
                </div>
            </div>
        </div>
    </PortalLayout>
</template>
