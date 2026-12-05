<script setup>
import InputError from '@/Components/InputError.vue';
import { useLang } from '@/Composables/useLang';
import { useForm } from '@inertiajs/vue3';
import { nextTick, onMounted, onUnmounted, ref, watch } from 'vue';

const props = defineProps({
    show: { type: Boolean, default: false },
    courseId: { type: Number, required: true },
    suggestedTitle: { type: String, default: '' },
});

const emit = defineEmits(['close']);

const { t } = useLang();

const form = useForm({ title: '', description: '' });
const nameInput = ref(null);

watch(
    () => props.show,
    async (isShown) => {
        if (!isShown) {
            return;
        }

        form.reset();
        form.clearErrors();
        form.title = props.suggestedTitle;

        await nextTick();
        nameInput.value?.focus();
        nameInput.value?.select();
    },
);

const close = () => {
    if (!form.processing) {
        emit('close');
    }
};

const submit = () => {
    form.post(route('admin.weeks.store', props.courseId), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            emit('close');
        },
    });
};

const closeOnEscape = (event) => {
    if (event.key === 'Escape' && props.show) {
        close();
    }
};

onMounted(() => document.addEventListener('keydown', closeOnEscape));
onUnmounted(() => document.removeEventListener('keydown', closeOnEscape));
</script>

<template>
    <Teleport to="body">
        <div v-if="show" class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true" :aria-label="t('instructor.content.new_week')">
            <div class="absolute inset-0 bg-vx-overlay/70" @click="close" />

            <form class="relative w-full max-w-lg rounded-xl border border-vx-line/30 bg-vx-surface shadow-2xl" @submit.prevent="submit">
                <header class="flex items-start gap-4 p-6 pb-5">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-vx-accent/10 text-vx-accent">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <rect x="3" y="5" width="18" height="16" rx="2" />
                            <path d="M3 10h18M8 3v4M16 3v4" stroke-linecap="round" />
                        </svg>
                    </span>
                    <div class="min-w-0 flex-1">
                        <h3 class="font-display text-xl font-semibold text-vx-ink">{{ t('instructor.content.new_week') }}</h3>
                        <p class="mt-1 text-sm text-vx-muted">{{ t('instructor.content.new_week_hint') }}</p>
                    </div>
                    <button type="button" class="text-vx-muted transition hover:text-vx-ink" :aria-label="t('instructor.content.close')" @click="close">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path d="M6 6l12 12M18 6L6 18" stroke-linecap="round" />
                        </svg>
                    </button>
                </header>

                <div class="space-y-5 px-6 pb-6">
                    <div>
                        <label for="new-week-name" class="mb-1.5 block text-sm font-semibold text-vx-ink">{{ t('instructor.content.week_name') }}</label>
                        <input
                            id="new-week-name"
                            ref="nameInput"
                            v-model="form.title"
                            type="text"
                            class="vx-input"
                            required
                            maxlength="255"
                        />
                        <p class="mt-1.5 text-xs text-vx-muted">{{ t('instructor.content.week_name_hint') }}</p>
                        <InputError class="mt-1" :message="form.errors.title" />
                    </div>

                    <div>
                        <label for="new-week-covers" class="mb-1.5 block text-sm font-semibold text-vx-ink">{{ t('instructor.content.week_covers') }}</label>
                        <textarea id="new-week-covers" v-model="form.description" rows="3" class="vx-input" maxlength="1000" />
                        <InputError class="mt-1" :message="form.errors.description" />
                    </div>
                </div>

                <footer class="flex items-center justify-end gap-3 border-t border-vx-line/20 px-6 py-4">
                    <button type="button" class="px-4 py-2.5 text-sm font-semibold text-vx-muted transition hover:text-vx-ink" @click="close">
                        {{ t('instructor.content.cancel') }}
                    </button>
                    <button type="submit" class="vx-btn vx-btn-primary" :disabled="form.processing">
                        {{ t('instructor.content.add_week') }}
                    </button>
                </footer>
            </form>
        </div>
    </Teleport>
</template>
