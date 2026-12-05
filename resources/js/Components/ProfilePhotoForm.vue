<script setup>
import InputError from '@/Components/InputError.vue';
import { useLang } from '@/Composables/useLang';
import { useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

const props = defineProps({
    photoUrl: {
        type: String,
        default: null,
    },
    name: {
        type: String,
        required: true,
    },
    storeUrl: {
        type: String,
        required: true,
    },
    destroyUrl: {
        type: String,
        required: true,
    },
});

const { t } = useLang();
const fileInput = ref(null);
const previewUrl = ref(props.photoUrl || null);

const uploadForm = useForm({
    photo: null,
});

const removeForm = useForm({});

const initials = computed(() =>
    (props.name || '')
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2)
        .map((part) => part[0])
        .join('')
        .toUpperCase(),
);

watch(
    () => props.photoUrl,
    (value) => {
        if (!uploadForm.photo) {
            previewUrl.value = value || null;
        }
    },
);

const openPicker = () => {
    fileInput.value?.click();
};

const onFileChange = (event) => {
    const file = event.target.files?.[0];

    if (!file) {
        return;
    }

    uploadForm.photo = file;
    previewUrl.value = URL.createObjectURL(file);

    uploadForm.post(props.storeUrl, {
        forceFormData: true,
        preserveScroll: true,
        onFinish: () => {
            uploadForm.reset('photo');
            if (fileInput.value) {
                fileInput.value.value = '';
            }
        },
    });
};

const removePhoto = () => {
    removeForm.delete(props.destroyUrl, {
        preserveScroll: true,
        onSuccess: () => {
            previewUrl.value = null;
        },
    });
};
</script>

<template>
    <div class="space-y-4">
        <div class="flex items-center gap-4">
            <span class="flex h-16 w-16 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-teal-mist font-display text-2xl font-semibold text-teal-dark">
                <img
                    v-if="previewUrl"
                    :src="previewUrl"
                    :alt="name"
                    class="h-full w-full object-cover"
                />
                <template v-else>{{ initials }}</template>
            </span>
            <div class="min-w-0">
                <p class="text-sm font-semibold text-navy">{{ t('portal.profile.photo_title') }}</p>
                <p class="mt-1 text-xs text-navy-muted">{{ t('portal.profile.photo_lead') }}</p>
            </div>
        </div>

        <input
            ref="fileInput"
            type="file"
            class="hidden"
            accept="image/jpeg,image/png,image/webp,image/heic,image/heif,.heic,.heif"
            @change="onFileChange"
        />

        <div class="flex flex-wrap gap-2">
            <button
                type="button"
                class="vx-btn vx-btn-sm vx-btn-solid"
                :disabled="uploadForm.processing"
                @click="openPicker"
            >
                {{ previewUrl ? t('portal.profile.photo_change') : t('portal.profile.photo_upload') }}
            </button>
            <button
                v-if="previewUrl || photoUrl"
                type="button"
                class="vx-btn vx-btn-sm vx-btn-outline"
                :disabled="removeForm.processing || uploadForm.processing"
                @click="removePhoto"
            >
                {{ t('portal.profile.photo_remove') }}
            </button>
        </div>

        <InputError :message="uploadForm.errors.photo" />
    </div>
</template>
