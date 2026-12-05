<script setup>
import AppButton from '@/Components/AppButton.vue';
import { useLang } from '@/Composables/useLang';

defineProps({
    modelValue: {
        type: String,
        required: true,
    },
});

defineEmits(['update:modelValue']);

const { t } = useLang();
</script>

<template>
    <div class="inline-flex w-full gap-1 rounded-lg border border-navy/15 p-1 sm:w-auto">
        <AppButton
            class="min-h-10 flex-1 sm:flex-none"
            variant="tab"
            :active="modelValue === 'cards'"
            @click="$emit('update:modelValue', 'cards')"
        >
            {{ t('admin.view.cards') }}
        </AppButton>
        <AppButton
            class="min-h-10 flex-1 sm:flex-none"
            variant="tab"
            :active="modelValue === 'table'"
            @click="$emit('update:modelValue', 'table')"
        >
            {{ t('admin.view.table') }}
        </AppButton>
    </div>
</template>
