<script setup>
import AppButton from '@/Components/AppButton.vue';
import { useLang } from '@/Composables/useLang';
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const page = usePage();
const { t } = useLang();

const reminder = computed(() => page.props.profileReminder);

const missingLabels = computed(() => {
    const missing = reminder.value?.missing ?? [];

    return missing.map((field) => t(`portal.profile.reminder.field.${field}`));
});

const dismiss = () => {
    router.delete(route('student.profile.reminder.dismiss'), {
        preserveScroll: true,
    });
};
</script>

<template>
    <div
        v-if="reminder?.show"
        class="border-b border-vx-accent/30 bg-vx-accent/10 px-3 py-3 text-vx-ink sm:px-4"
        role="status"
    >
        <div class="mx-auto flex max-w-7xl flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center sm:justify-between">
            <div class="min-w-0 flex-1">
                <p class="text-sm font-semibold text-vx-ink">
                    {{ t('portal.profile.reminder.title') }}
                </p>
                <p class="mt-0.5 text-sm leading-relaxed text-vx-muted">
                    {{ t('portal.profile.reminder.body') }}
                    <span v-if="missingLabels.length" class="text-vx-ink/80">
                        {{ missingLabels.join(t('portal.profile.reminder.list_separator')) }}
                    </span>
                </p>
            </div>
            <div class="flex w-full shrink-0 flex-col gap-2 sm:w-auto sm:flex-row sm:flex-wrap sm:items-center">
                <Link
                    :href="reminder.profile_url"
                    class="inline-flex min-h-10 w-full items-center justify-center rounded-lg border border-vx-accent/40 bg-vx-accent/15 px-3 py-1.5 text-sm font-medium text-vx-ink transition hover:bg-vx-accent/25 sm:w-auto"
                >
                    {{ t('portal.profile.reminder.complete') }}
                </Link>
                <AppButton class="w-full sm:w-auto" variant="ghost" size="sm" type="button" @click="dismiss">
                    {{ t('portal.profile.reminder.dismiss') }}
                </AppButton>
            </div>
        </div>
    </div>
</template>
