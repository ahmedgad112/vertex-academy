<script setup>
import { askConfirm } from '@/Composables/useConfirm';
import InputError from '@/Components/InputError.vue';
import { useLang } from '@/Composables/useLang';
import { useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import LectureCard from './LectureCard.vue';

const props = defineProps({
    week: Object,
    index: { type: Number, default: null },
    maxUpload: String,
    portal: { type: String, default: 'instructor' },
});

const contentRoute = (name, ...args) => route(`${props.portal}.${name}`, ...args);

const { t } = useLang();

const isEditing = ref(false);
const isAddingLecture = ref(false);

const editForm = useForm({
    title: props.week.title,
});

const lectureForm = useForm({
    title: '',
    description: '',
    is_free_preview: false,
});

const saveWeek = () => {
    editForm.patch(contentRoute('weeks.update', props.week.id), {
        preserveScroll: true,
        onSuccess: () => {
            isEditing.value = false;
        },
    });
};

const removeWeek = async () => {
    if (await askConfirm(t('instructor.content.confirm_week'))) {
        useForm({}).delete(contentRoute('weeks.destroy', props.week.id), { preserveScroll: true });
    }
};

const addLecture = () => {
    lectureForm.post(contentRoute('lectures.store', props.week.id), {
        preserveScroll: true,
        onSuccess: () => {
            lectureForm.reset();
            isAddingLecture.value = false;
        },
    });
};
</script>

<template>
    <section v-if="week.locked" class="vx-card flex items-center gap-4 border-dashed p-5 opacity-80">
        <span
            v-if="index"
            class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-vx-elevated font-display text-lg font-semibold text-vx-muted"
        >
            {{ index }}
        </span>
        <svg
            v-else
            class="h-6 w-6 shrink-0 text-vx-muted"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="1.8"
            aria-hidden="true"
        >
            <rect x="5" y="11" width="14" height="9" rx="2" />
            <path d="M8 11V8a4 4 0 0 1 8 0v3" stroke-linecap="round" />
        </svg>
        <div class="min-w-0">
            <h3 class="truncate font-display text-xl font-semibold text-vx-ink">{{ week.title }}</h3>
            <p class="mt-0.5 text-sm text-vx-muted">
                {{ t('instructor.content.locked', { name: week.owner_name || t('instructor.content.another_instructor') }) }}
            </p>
        </div>
    </section>

    <section v-else class="vx-card overflow-hidden">
        <div v-if="!isEditing" class="flex flex-wrap items-center gap-4 p-5">
            <span
                v-if="index"
                class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-vx-accent/10 font-display text-lg font-semibold text-vx-accent"
            >
                {{ index }}
            </span>
            <div class="min-w-0 flex-1">
                <h3 class="truncate font-display text-xl font-semibold text-vx-ink">{{ week.title }}</h3>
                <p class="mt-0.5 text-sm text-vx-muted">
                    {{ t('instructor.content.lectures_count', { count: week.lectures.length }) }}
                </p>
            </div>
            <div class="flex shrink-0 gap-3 text-sm">
                <button type="button" class="font-semibold text-vx-accent hover:text-vx-accent-hover" @click="isEditing = true">
                    {{ t('instructor.content.edit') }}
                </button>
                <button type="button" class="font-semibold text-red-600 hover:text-red-500" @click="removeWeek">
                    {{ t('instructor.content.delete') }}
                </button>
            </div>
        </div>

        <form v-else class="flex flex-wrap items-start gap-3 border-b border-vx-line/20 p-5" @submit.prevent="saveWeek">
            <div class="min-w-[16rem] flex-1">
                <input v-model="editForm.title" type="text" class="vx-input" required :placeholder="t('instructor.content.week_title_ph')" />
                <InputError class="mt-1" :message="editForm.errors.title" />
            </div>
            <button type="submit" class="vx-btn vx-btn-primary" :disabled="editForm.processing">{{ t('instructor.content.save') }}</button>
            <button type="button" class="vx-btn vx-btn-outline" @click="isEditing = false">{{ t('instructor.content.cancel') }}</button>
        </form>

        <div class="space-y-5 border-t border-vx-line/20 p-5" :class="{ 'border-t-0': isEditing }">
            <div class="space-y-3">
                <LectureCard v-for="lecture in week.lectures" :key="lecture.id" :lecture="lecture" :max-upload="maxUpload" :portal="portal" />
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
