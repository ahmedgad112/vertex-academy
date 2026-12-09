<script setup>
import { askConfirm } from '@/Composables/useConfirm';
import InputError from '@/Components/InputError.vue';
import { useLang } from '@/Composables/useLang';
import { useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    lecture: Object,
    maxUpload: String,
    portal: { type: String, default: 'instructor' },
});

const contentRoute = (name, ...args) => route(`${props.portal}.${name}`, ...args);

const { t } = useLang();

const isEditing = ref(false);
const fileInput = ref(null);

const editForm = useForm({
    title: props.lecture.title,
    description: props.lecture.description || '',
    is_free_preview: props.lecture.is_free_preview,
});

const uploadForm = useForm({
    title: '',
    file: null,
});

const saveLecture = () => {
    editForm.patch(contentRoute('lectures.update', props.lecture.id), {
        preserveScroll: true,
        onSuccess: () => {
            isEditing.value = false;
        },
    });
};

const removeLecture = async () => {
    if (await askConfirm(t('instructor.content.confirm_lecture'))) {
        useForm({}).delete(contentRoute('lectures.destroy', props.lecture.id), { preserveScroll: true });
    }
};

const uploadMaterial = () => {
    uploadForm.post(contentRoute('materials.store', props.lecture.id), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            uploadForm.reset();

            if (fileInput.value) {
                fileInput.value.value = '';
            }
        },
    });
};

const removeMaterial = async (material) => {
    if (await askConfirm(t('instructor.content.confirm_material'))) {
        useForm({}).delete(contentRoute('materials.destroy', material.id), { preserveScroll: true });
    }
};
</script>

<template>
    <div class="rounded-lg border border-vx-line/30 bg-vx-bg p-4">
        <div v-if="!isEditing" class="flex items-start justify-between gap-3">
            <div class="min-w-0">
                <h4 class="flex flex-wrap items-center gap-2 font-medium text-vx-ink">
                    {{ lecture.title }}
                    <span v-if="lecture.is_free_preview" class="rounded-sm bg-vx-accent/10 px-2 py-0.5 text-xs font-semibold text-vx-accent">
                        {{ t('instructor.content.free_preview_badge') }}
                    </span>
                </h4>
                <p v-if="lecture.description" class="mt-1 whitespace-pre-line text-sm text-vx-muted">{{ lecture.description }}</p>
            </div>
            <div class="flex shrink-0 gap-3 text-sm">
                <button type="button" class="font-semibold text-vx-accent hover:text-vx-accent-hover" @click="isEditing = true">
                    {{ t('instructor.content.edit') }}
                </button>
                <button type="button" class="font-semibold text-red-600 hover:text-red-500" @click="removeLecture">
                    {{ t('instructor.content.delete') }}
                </button>
            </div>
        </div>

        <form v-else class="space-y-3" @submit.prevent="saveLecture">
            <div>
                <input v-model="editForm.title" type="text" class="vx-input" required :placeholder="t('instructor.content.lecture_title')" />
                <InputError class="mt-1" :message="editForm.errors.title" />
            </div>
            <textarea v-model="editForm.description" rows="3" class="vx-input" :placeholder="t('instructor.content.lecture_description')" />
            <label class="flex items-start gap-2 text-sm text-vx-ink">
                <input v-model="editForm.is_free_preview" type="checkbox" class="mt-0.5 rounded border-vx-line/40" />
                <span>
                    {{ t('instructor.content.free_preview') }}
                    <span class="block text-xs text-vx-muted">{{ t('instructor.content.free_preview_hint') }}</span>
                </span>
            </label>
            <div class="flex gap-3">
                <button type="submit" class="vx-btn vx-btn-primary" :disabled="editForm.processing">{{ t('instructor.content.save') }}</button>
                <button type="button" class="vx-btn vx-btn-outline" @click="isEditing = false">{{ t('instructor.content.cancel') }}</button>
            </div>
        </form>

        <div class="mt-4 border-t border-vx-line/20 pt-3">
            <p class="vx-mono-label">{{ t('instructor.content.materials') }}</p>

            <ul v-if="lecture.materials.length" class="mt-2 divide-y divide-vx-line/20">
                <li v-for="material in lecture.materials" :key="material.id" class="flex flex-wrap items-center justify-between gap-2 py-2">
                    <div class="flex min-w-0 items-center gap-3">
                        <span
                            class="shrink-0 rounded-sm px-2 py-0.5 text-xs font-semibold"
                            :class="material.type === 'video' ? 'bg-vx-accent/10 text-vx-accent' : 'bg-vx-gold/15 text-vx-gold'"
                        >
                            {{ material.type_label }}
                        </span>
                        <span class="truncate text-sm text-vx-ink">{{ material.title }}</span>
                        <span class="shrink-0 text-xs text-vx-muted">{{ material.size_label }}</span>
                    </div>
                    <div class="flex shrink-0 gap-3 text-sm">
                        <a :href="material.url" target="_blank" rel="noopener" class="font-semibold text-vx-accent hover:text-vx-accent-hover">
                            {{ t('instructor.content.open') }}
                        </a>
                        <a :href="material.download_url" class="font-semibold text-vx-accent hover:text-vx-accent-hover">
                            {{ t('instructor.content.download') }}
                        </a>
                        <button type="button" class="font-semibold text-red-600 hover:text-red-500" @click="removeMaterial(material)">
                            {{ t('instructor.content.delete') }}
                        </button>
                    </div>
                </li>
            </ul>
            <p v-else class="mt-2 text-sm text-vx-muted">{{ t('instructor.content.no_materials') }}</p>

            <form class="mt-3 grid gap-3 sm:grid-cols-[1fr_1fr_auto] sm:items-start" @submit.prevent="uploadMaterial">
                <div>
                    <input
                        ref="fileInput"
                        type="file"
                        accept=".pdf,.mp4,.webm,.mov,application/pdf,video/mp4,video/webm,video/quicktime"
                        class="vx-input !p-2 text-sm file:me-3 file:rounded file:border-0 file:bg-vx-accent/10 file:px-3 file:py-1.5 file:text-sm file:font-semibold file:text-vx-accent"
                        required
                        @input="uploadForm.file = $event.target.files[0]"
                    />
                    <p class="mt-1 text-xs text-vx-muted">{{ t('instructor.content.file_hint', { size: maxUpload }) }}</p>
                    <InputError class="mt-1" :message="uploadForm.errors.file" />
                </div>
                <input v-model="uploadForm.title" type="text" class="vx-input" :placeholder="t('instructor.content.material_title')" />
                <button type="submit" class="vx-btn vx-btn-primary" :disabled="uploadForm.processing || !uploadForm.file">
                    <template v-if="uploadForm.processing && uploadForm.progress">
                        {{ t('instructor.content.uploading', { percent: uploadForm.progress.percentage }) }}
                    </template>
                    <template v-else>{{ t('instructor.content.upload') }}</template>
                </button>
            </form>
        </div>
    </div>
</template>
