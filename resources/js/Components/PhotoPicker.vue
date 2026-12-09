<script setup>
import InputError from '@/Components/InputError.vue';
import { compressImage, formatBytes } from '@/Composables/compressImage';
import { useLang } from '@/Composables/useLang';
import { onBeforeUnmount, ref } from 'vue';

/**
 * Required profile photo on the enrol form. Any size or quality is accepted:
 * the photo is shrunk in the browser, and the server compresses it again.
 */
const props = defineProps({
    id: { type: String, default: 'photo' },
    label: { type: String, required: true },
    hint: { type: String, default: '' },
    modelValue: { type: [File, Object], default: null },
    error: { type: String, default: null },
    maxKb: { type: Number, default: 20480 },
});

const emit = defineEmits(['update:modelValue']);
const { t } = useLang();

const input = ref(null);
const previewUrl = ref(null);
const busy = ref(false);
const localError = ref(null);

const ACCEPT = 'image/jpeg,image/png,image/webp,image/heic,image/heif';

const setPreview = (file) => {
    if (previewUrl.value) {
        URL.revokeObjectURL(previewUrl.value);
    }
    previewUrl.value = file ? URL.createObjectURL(file) : null;
};

const pick = async (event) => {
    const file = event.target.files?.[0];
    localError.value = null;
    if (!file) {
        return;
    }

    const isHeic = /\.(heic|heif)$/i.test(file.name);
    if (!file.type.startsWith('image/') && !isHeic) {
        localError.value = t('auth.enrol.photo_type');
        return;
    }

    busy.value = true;
    const prepared = await compressImage(file, { maxSide: 1200, quality: 0.85, skipBelowBytes: 300 * 1024 });
    busy.value = false;

    if (prepared.size > props.maxKb * 1024) {
        localError.value = t('auth.enrol.file_too_big', { size: formatBytes(prepared.size), max: formatBytes(props.maxKb * 1024) });
        emit('update:modelValue', null);
        setPreview(null);
        return;
    }

    setPreview(prepared);
    emit('update:modelValue', prepared);
};

const clear = () => {
    emit('update:modelValue', null);
    setPreview(null);
    if (input.value) {
        input.value.value = '';
    }
};

onBeforeUnmount(() => setPreview(null));
</script>

<template>
    <div>
        <span class="block text-sm font-medium text-vx-ink">{{ label }} <span class="text-vx-accent">*</span></span>
        <div class="mt-1.5 flex items-center gap-4 rounded-2xl border border-dashed p-3 transition sm:p-4" :class="error || localError ? 'border-rose-500/60' : 'border-vx-line/40'">
            <button
                type="button"
                class="relative flex h-20 w-20 shrink-0 items-center justify-center overflow-hidden rounded-full border border-vx-line/30 bg-vx-elevated text-vx-muted transition hover:border-vx-accent"
                :aria-label="label"
                @click="input?.click()"
            >
                <img v-if="previewUrl" :src="previewUrl" alt="" class="h-full w-full object-cover" />
                <svg v-else class="h-8 w-8" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.83 6.18A2.31 2.31 0 015.18 7.23c-.38.05-.76.11-1.13.17C2.99 7.58 2.25 8.5 2.25 9.57V18A2.25 2.25 0 004.5 20.25h15A2.25 2.25 0 0021.75 18V9.57c0-1.07-.74-1.99-1.8-2.17a47.9 47.9 0 00-1.13-.17 2.31 2.31 0 01-1.64-1.06l-.82-1.31a2.19 2.19 0 00-1.74-1.04 48.8 48.8 0 00-5.23 0 2.19 2.19 0 00-1.74 1.04l-.82 1.31zM16.5 12.75a4.5 4.5 0 11-9 0 4.5 4.5 0 019 0z" />
                </svg>
                <span v-if="busy" class="absolute inset-0 flex items-center justify-center bg-black/40 text-xs font-semibold text-white">…</span>
            </button>
            <div class="min-w-0 flex-1 space-y-2">
                <p class="text-xs leading-relaxed text-vx-muted">{{ hint }}</p>
                <div class="flex flex-wrap gap-2">
                    <button type="button" class="vx-btn vx-btn-sm vx-btn-primary" :disabled="busy" @click="input?.click()">
                        {{ modelValue ? t('auth.enrol.photo_change') : t('auth.enrol.photo_choose') }}
                    </button>
                    <button v-if="modelValue" type="button" class="vx-btn vx-btn-sm" @click="clear">{{ t('auth.enrol.photo_remove') }}</button>
                </div>
            </div>
            <input :id="id" ref="input" type="file" class="sr-only" :accept="`${ACCEPT},.heic,.heif`" @change="pick" />
        </div>
        <InputError class="mt-1.5" :message="localError || error" />
    </div>
</template>
