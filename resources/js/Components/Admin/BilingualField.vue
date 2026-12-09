<script setup>
import InputError from '@/Components/InputError.vue';

/**
 * English + Arabic inputs side by side for one translatable field.
 */
defineProps({
    label: { type: String, required: true },
    en: { type: String, default: '' },
    ar: { type: String, default: '' },
    errorEn: { type: String, default: null },
    errorAr: { type: String, default: null },
    multiline: { type: Boolean, default: false },
    rows: { type: Number, default: 5 },
});

defineEmits(['update:en', 'update:ar']);
</script>

<template>
    <div>
        <p class="text-xs font-semibold uppercase tracking-[0.14em] text-navy-muted rtl:tracking-normal">{{ label }}</p>
        <div class="mt-2.5 grid gap-3 md:grid-cols-2">
            <div>
                <textarea v-if="multiline" :value="en" :rows="rows" dir="ltr" class="vx-input" placeholder="English" @input="$emit('update:en', $event.target.value)" />
                <input v-else :value="en" type="text" dir="ltr" class="vx-input" placeholder="English" @input="$emit('update:en', $event.target.value)" />
                <InputError class="mt-1" :message="errorEn" />
            </div>
            <div>
                <textarea v-if="multiline" :value="ar" :rows="rows" dir="rtl" class="vx-input" placeholder="العربية" @input="$emit('update:ar', $event.target.value)" />
                <input v-else :value="ar" type="text" dir="rtl" class="vx-input" placeholder="العربية" @input="$emit('update:ar', $event.target.value)" />
                <InputError class="mt-1" :message="errorAr" />
            </div>
        </div>
    </div>
</template>
