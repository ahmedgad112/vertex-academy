<script setup>
import InputError from '@/Components/InputError.vue';
import { compressImage, formatBytes } from '@/Composables/compressImage';
import { useLang } from '@/Composables/useLang';
import { ref } from 'vue';

/**
 * PDF or photo picker for enrol documents. Photos are shrunk in the browser first,
 * and anything still over the limit is refused before it is sent.
 */
const props = defineProps({
    id: { type: String, required: true },
    label: { type: String, required: true },
    hint: { type: String, default: '' },
    modelValue: { type: [File, Object], default: null },
    error: { type: String, default: null },
    maxKb: { type: Number, default: 5120 },
    required: { type: Boolean, default: true },
});

const emit = defineEmits(['update:modelValue']);
const { t } = useLang();

const input = ref(null);
const busy = ref(false);
const localError = ref(null);
const dragging = ref(false);

const accept = 'application/pdf,image/jpeg,image/png,image/webp';

const pick = async (file) => {
    localError.value = null;
    if (!file) {
        return;
    }
    if (!accept.split(',').includes(file.type)) {
        localError.value = t('auth.enrol.file_type');
        return;
    }

    busy.value = true;
    const prepared = await compressImage(file);
    busy.value = false;

    if (prepared.size > props.maxKb * 1024) {
        localError.value = t('auth.enrol.file_too_big', { size: formatBytes(prepared.size), max: formatBytes(props.maxKb * 1024) });
        emit('update:modelValue', null);
        return;
    }

    emit('update:modelValue', prepared);
};

const clear = () => {
    emit('update:modelValue', null);
    if (input.value) {
        input.value.value = '';
    }
};
</script>

<template>
    <div>
        <label :for="id" class="block text-sm font-medium text-vx-ink">
            {{ label }} <span v-if="required" class="text-vx-accent">*</span>
        </label>

        <div
            class="mt-1.5 flex items-center gap-3 rounded-xl border-2 border-dashed p-3 transition"
            :class="[
                dragging ? 'border-vx-accent bg-vx-accent/5' : modelValue ? 'border-vx-accent/40 bg-vx-accent/5' : 'border-vx-line/35 bg-vx-surface/50',
                error || localError ? '!border-rose-500/60' : '',
            ]"
            @dragover.prevent="dragging = true"
            @dragleave.prevent="dragging = false"
            @drop.prevent="dragging = false; pick($event.dataTransfer?.files?.[0])"
        >
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-vx-accent/15 text-vx-accent">
                <svg v-if="!modelValue" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5" />
                </svg>
                <svg v-else class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                </svg>
            </span>

            <div class="min-w-0 flex-1">
                <p v-if="busy" class="text-sm text-vx-muted">{{ t('auth.enrol.compressing') }}</p>
                <template v-else-if="modelValue">
                    <p class="truncate text-sm font-semibold text-vx-ink" dir="ltr">{{ modelValue.name }}</p>
                    <p class="text-xs text-vx-muted">{{ formatBytes(modelValue.size) }}</p>
                </template>
                <template v-else>
                    <p class="text-sm font-semibold text-vx-ink">{{ t('auth.enrol.choose_file') }}</p>
                    <p class="text-xs text-vx-muted">{{ hint || t('auth.enrol.file_hint', { max: formatBytes(maxKb * 1024) }) }}</p>
                </template>
            </div>

            <button v-if="modelValue && !busy" type="button" class="shrink-0 rounded-lg px-2.5 py-1.5 text-xs font-semibold text-vx-muted transition hover:text-rose-500" @click="clear">
                {{ t('auth.enrol.remove_file') }}
            </button>
            <button type="button" class="shrink-0 rounded-lg border border-vx-line/40 px-3 py-1.5 text-xs font-semibold text-vx-ink transition hover:border-vx-accent hover:text-vx-accent" :disabled="busy" @click="input?.click()">
                {{ modelValue ? t('auth.enrol.change_file') : t('auth.enrol.browse') }}
            </button>
            <input :id="id" ref="input" type="file" :accept="accept" class="sr-only" @change="pick($event.target.files?.[0])" />
        </div>
        <InputError class="mt-1.5" :message="localError || error" />
    </div>
</template>
