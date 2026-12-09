<script setup>
import { askConfirm } from '@/Composables/useConfirm';
import InputError from '@/Components/InputError.vue';
import { useLang } from '@/Composables/useLang';
import LectureCard from '@/Pages/Instructor/Courses/Partials/LectureCard.vue';
import { useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    week: Object,
    index: { type: Number, required: true },
    maxUpload: String,
});

const { t } = useLang();

const isOpen = ref(false);
const isEditing = ref(false);
const isAddingLecture = ref(false);

const editForm = useForm({
    title: props.week.title,
    description: props.week.description ?? '',
});

const lectureForm = useForm({
    title: '',
    description: '',
    is_free_preview: false,
});

const fileCount = computed(() => props.week.lectures.reduce((total, lecture) => total + lecture.materials.length, 0));

const saveWeek = () => {
    editForm.patch(route('admin.weeks.update', props.week.id), {
        preserveScroll: true,
        onSuccess: () => {
            isEditing.value = false;
        },
    });
};

const removeWeek = async () => {
    if (await askConfirm(t('instructor.content.confirm_week'))) {
        useForm({}).delete(route('admin.weeks.destroy', props.week.id), { preserveScroll: true });
    }
};

const addLecture = () => {
    lectureForm.post(route('admin.lectures.store', props.week.id), {
        preserveScroll: true,
        onSuccess: () => {
            lectureForm.reset();
            isAddingLecture.value = false;
        },
    });
};
</script>

<template>
    <section class="vx-card overflow-hidden">
        <button
            type="button"
            class="flex w-full items-center gap-4 p-5 text-start transition hover:bg-vx-elevated/40"
            :aria-expanded="isOpen"
            @click="isOpen = !isOpen"
        >
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-vx-accent/10 font-display text-lg font-semibold text-vx-accent">
                {{ index }}
            </span>

            <span class="min-w-0 flex-1">
                <span class="block truncate font-display text-xl font-semibold text-vx-ink">{{ week.title }}</span>
                <span class="mt-0.5 block text-sm text-vx-muted">
                    {{ t('instructor.content.lectures_count', { count: week.lectures.length }) }}
                    · {{ t('instructor.content.files_count', { count: fileCount }) }}
                </span>
            </span>

            <span
                v-if="week.owner_name"
                class="hidden shrink-0 rounded-full border border-vx-line/30 px-3 py-1 text-xs font-medium text-vx-muted sm:inline-block"
            >
                {{ t('instructor.content.created_by', { name: week.owner_name }) }}
            </span>

            <svg
                class="h-5 w-5 shrink-0 text-vx-muted transition-transform"
                :class="{ 'rotate-180': isOpen }"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="1.8"
                aria-hidden="true"
            >
                <path d="M6 9l6 6 6-6" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
        </button>

        <div v-if="isOpen" class="space-y-5 border-t border-vx-line/20 p-5">
            <p v-if="week.description" class="whitespace-pre-line text-sm text-vx-muted">{{ week.description }}</p>

            <div class="flex gap-3 text-sm">
                <button type="button" class="font-semibold text-vx-accent hover:text-vx-accent-hover" @click="isEditing = true">
                    {{ t('instructor.content.edit') }}
                </button>
                <button type="button" class="font-semibold text-red-600 hover:text-red-500" @click="removeWeek">
                    {{ t('instructor.content.delete') }}
                </button>
            </div>

            <form v-if="isEditing" class="space-y-3 rounded-lg border border-dashed border-vx-line/40 p-4" @submit.prevent="saveWeek">
                <div>
                    <input v-model="editForm.title" type="text" class="vx-input" required :placeholder="t('instructor.content.week_title_ph')" />
                    <InputError class="mt-1" :message="editForm.errors.title" />
                </div>
                <div>
                    <textarea v-model="editForm.description" rows="2" class="vx-input" maxlength="1000" :placeholder="t('instructor.content.week_covers')" />
                    <InputError class="mt-1" :message="editForm.errors.description" />
                </div>
                <div class="flex gap-3">
                    <button type="submit" class="vx-btn vx-btn-primary" :disabled="editForm.processing">{{ t('instructor.content.save') }}</button>
                    <button type="button" class="vx-btn vx-btn-outline" @click="isEditing = false">{{ t('instructor.content.cancel') }}</button>
                </div>
            </form>

            <div class="space-y-3">
                <LectureCard v-for="lecture in week.lectures" :key="lecture.id" :lecture="lecture" :max-upload="maxUpload" portal="admin" />
                <p v-if="!week.lectures.length" class="text-sm text-vx-muted">{{ t('instructor.content.no_lectures') }}</p>
            </div>

            <div>
                <button v-if="!isAddingLecture" type="button" class="vx-btn vx-btn-outline" @click="isAddingLecture = true">
                    + {{ t('instructor.content.add_lecture') }}
                </button>

                <form v-else class="space-y-3 rounded-lg border border-dashed border-vx-line/40 p-4" @submit.prevent="addLecture">
                    <div>
                        <input v-model="lectureForm.title" type="text" class="vx-input" required :placeholder="t('instructor.content.lecture_title')" />
                        <InputError class="mt-1" :message="lectureForm.errors.title" />
                    </div>
                    <textarea v-model="lectureForm.description" rows="3" class="vx-input" :placeholder="t('instructor.content.lecture_description')" />
                    <label class="flex items-start gap-2 text-sm text-vx-ink">
                        <input v-model="lectureForm.is_free_preview" type="checkbox" class="mt-0.5 rounded border-vx-line/40" />
                        <span>
                            {{ t('instructor.content.free_preview') }}
                            <span class="block text-xs text-vx-muted">{{ t('instructor.content.free_preview_hint') }}</span>
                        </span>
                    </label>
                    <div class="flex gap-3">
                        <button type="submit" class="vx-btn vx-btn-primary" :disabled="lectureForm.processing">{{ t('instructor.content.add_lecture') }}</button>
                        <button type="button" class="vx-btn vx-btn-outline" @click="isAddingLecture = false">{{ t('instructor.content.cancel') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </section>
</template>
