<script setup>
import AppButton from '@/Components/AppButton.vue';
import { useLang } from '@/Composables/useLang';
import { router, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const page = usePage();
const { t } = useLang();

const impersonation = computed(() => page.props.impersonation);

const leave = () => {
    router.post(route('impersonation.leave'));
};
</script>

<template>
    <div
        v-if="impersonation?.active"
        class="shrink-0 border-b border-gold/35 bg-navy px-3 py-2.5 text-ivory shadow-sm sm:px-4"
    >
        <div class="flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center sm:justify-between">
            <div class="flex min-w-0 items-start gap-3 sm:items-center">
                <span
                    class="mt-0.5 inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-gold/30 bg-ivory/10 text-gold sm:mt-0"
                    aria-hidden="true"
                >
                    <svg viewBox="0 0 20 20" fill="currentColor" class="h-4 w-4">
                        <path
                            fill-rule="evenodd"
                            d="M10 2a4 4 0 100 8 4 4 0 000-8zM4 14a6 6 0 1112 0v1H4v-1z"
                            clip-rule="evenodd"
                        />
                    </svg>
                </span>
                <p class="min-w-0 break-words text-sm leading-snug">
                    {{
                        t('impersonation.banner', {
                            name: page.props.auth.user?.name || '',
                            admin: impersonation.impersonator_name || '',
                        })
                    }}
                </p>
            </div>
            <AppButton class="w-full shrink-0 sm:w-auto" variant="banner" size="sm" @click="leave">
                <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path
                        fill-rule="evenodd"
                        d="M7.707 14.707a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414l4-4a1 1 0 111.414 1.414L5.414 9H15a1 1 0 110 2H5.414l2.293 2.293a1 1 0 010 1.414z"
                        clip-rule="evenodd"
                    />
                </svg>
                {{ t('impersonation.stop') }}
            </AppButton>
        </div>
    </div>
</template>
