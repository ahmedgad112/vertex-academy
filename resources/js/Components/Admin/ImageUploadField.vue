<script setup>
import InputError from '@/Components/InputError.vue';
import { useLang } from '@/Composables/useLang';
import { computed, onBeforeUnmount, ref } from 'vue';

/**
 * Image picker with a large preview, used by the admin forms.
 * v-model:file holds the chosen File, v-model:remove flags removing the current image.
 */
const props = defineProps({
    label: { type: String, required: true },
    currentUrl: { type: String, default: null },
    file: { type: [File, Object], default: null },
    remove: { type: Boolean, default: false },
    error: { type: String, default: null },
    hint: { type: String, default: null },
    aspect: { type: String, default: 'aspect-[16/9]' },
    canRemove: { type: Boolean, default: true },
});

const emit = defineEmits(['update:file', 'update:remove']);
const { t } = useLang();

const input = ref(null);
const previewUrl = ref(null);
const dragging = ref(false);

const shownImage = computed(() => (props.remove ? null : previewUrl.value || props.currentUrl));

const pick = (file) => {
    if (!file || !file.type.startsWith('image/')) {
        return;
    }
    if (previewUrl.value) {
        URL.revokeObjectURL(previewUrl.value);
    }
    previewUrl.value = URL.createObjectURL(file);
    emit('update:file', file);
    emit('update:remove', false);
};

const clear = () => {
    if (previewUrl.value) {
        URL.revokeObjectURL(previewUrl.value);
        previewUrl.value = null;
    }
    if (input.value) {
        input.value.value = '';
    }
    emit('update:file', null);
    emit('update:remove', true);
};

const onDrop = (event) => {
    dragging.value = false;
    pick(event.dataTransfer?.files?.[0]);
};

onBeforeUnmount(() => {
    if (previewUrl.value) {
        URL.revokeObjectURL(previewUrl.value);
    }
});
</script>

<template>
    <div>
        <p class="text-xs font-semibold uppercase tracking-[0.14em] text-navy-muted rtl:tracking-normal">{{ label }}</p>

        <div
            class="group relative mt-2.5 overflow-hidden rounded-2xl border-2 border-dashed transition"
            :class="[aspect, dragging ? 'border-teal bg-teal-mist/40' : 'border-navy/15 bg-navy/[0.03] hover:border-teal/50']"
            @dragover.prevent="dragging = true"
            @dragleave.prevent="dragging = false"
            @drop.prevent="onDrop"
        >
            <img v-if="shownImage" :src="shownImage" alt="" class="absolute inset-0 h-full w-full object-cover" />

            <button
                type="button"
                class="absolute inset-0 flex flex-col items-center justify-center gap-2 text-sm font-semibold transition"
                :class="shownImage ? 'bg-navy/0 text-transparent hover:bg-navy/55 hover:text-white' : 'text-navy-muted'"
                @click="input?.click()"
            >
                <svg class="h-8 w-8" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5" />
                </svg>
                {{ shownImage ? t('admin.media.replace') : t('admin.media.choose') }}
            </button>

            <input ref="input" type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" @change="pick($event.target.files?.[0])" />
        </div>

        <div class="mt-2 flex flex-wrap items-center justify-between gap-2">
            <p class="text-xs text-navy-muted">{{ hint || t('admin.media.hint') }}</p>
            <button
                v-if="shownImage && canRemove"
                type="button"
                class="text-xs font-semibold text-red-600 transition hover:text-red-700"
                @click="clear"
            >
                {{ t('admin.media.remove') }}
            </button>
        </div>
        <InputError class="mt-1" :message="error" />
    </div>
</template>
