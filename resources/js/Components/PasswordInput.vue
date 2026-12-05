<script setup>
import { useLang } from '@/Composables/useLang';
import { ref } from 'vue';

defineOptions({ inheritAttrs: false });

const model = defineModel({ type: String, default: '' });

const { t } = useLang();
const isVisible = ref(false);
</script>

<template>
    <div class="relative">
        <input
            v-bind="$attrs"
            v-model="model"
            :type="isVisible ? 'text' : 'password'"
            class="pe-12"
            autocapitalize="off"
            spellcheck="false"
        />

        <button
            type="button"
            class="absolute inset-y-0 end-0 flex items-center px-3 text-vx-muted transition hover:text-vx-accent focus:outline-none focus-visible:text-vx-accent"
            :aria-label="isVisible ? t('auth.password.hide') : t('auth.password.show')"
            :title="isVisible ? t('auth.password.hide') : t('auth.password.show')"
            :aria-pressed="isVisible.toString()"
            @click="isVisible = !isVisible"
        >
            <svg v-if="!isVisible" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z" />
                <circle cx="12" cy="12" r="3" stroke-width="1.7" />
            </svg>
            <svg v-else class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18M10.6 10.6a2 2 0 002.8 2.8M9.9 5.1A10.4 10.4 0 0112 5c6.4 0 10 7 10 7a17.6 17.6 0 01-2.2 3.2M6.6 6.6C3.9 8.3 2 12 2 12s3.6 7 10 7a9.8 9.8 0 005.4-1.6" />
            </svg>
        </button>
    </div>
</template>
