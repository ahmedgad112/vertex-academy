<script setup>
import { answerConfirm, confirmState } from '@/Composables/useConfirm';
import { useLang } from '@/Composables/useLang';
import { router } from '@inertiajs/vue3';
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';

const { t } = useLang();
const confirmButton = ref(null);
let previousFocus = null;

const toneClasses = computed(
    () =>
        ({
            danger: { icon: 'bg-rose-500/10 text-rose-600 dark:text-rose-300', button: 'vx-btn-danger' },
            warning: { icon: 'bg-amber-500/15 text-amber-600 dark:text-amber-300', button: 'vx-btn-danger' },
            primary: { icon: 'bg-teal-mist text-teal-dark', button: 'vx-btn-solid' },
        })[confirmState.tone] ?? { icon: 'bg-rose-500/10 text-rose-600', button: 'vx-btn-danger' },
);

watch(
    () => confirmState.open,
    async (open) => {
        if (open) {
            previousFocus = document.activeElement;
            await nextTick();
            confirmButton.value?.focus();

            return;
        }
        previousFocus?.focus?.();
    },
);

const onKeydown = (event) => {
    if (confirmState.open && event.key === 'Escape') {
        event.preventDefault();
        answerConfirm(false);
    }
};

let stopNavigationListener = null;
onMounted(() => {
    document.addEventListener('keydown', onKeydown);
    stopNavigationListener = router.on('navigate', () => confirmState.open && answerConfirm(false));
});
onBeforeUnmount(() => {
    document.removeEventListener('keydown', onKeydown);
    stopNavigationListener?.();
});
</script>

<template>
    <Teleport to="body">
        <Transition
            enter-active-class="transition duration-150 ease-out"
            enter-from-class="opacity-0"
            leave-active-class="transition duration-100 ease-in"
            leave-to-class="opacity-0"
        >
            <div v-if="confirmState.open" class="fixed inset-0 z-[100] flex items-center justify-center bg-navy-deep/60 p-4 backdrop-blur-sm" @click.self="answerConfirm(false)">
                <div
                    role="alertdialog"
                    aria-modal="true"
                    aria-labelledby="confirm-dialog-title"
                    aria-describedby="confirm-dialog-message"
                    class="vx-card w-full max-w-md p-6 shadow-2xl"
                >
                    <div class="flex gap-4">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full" :class="toneClasses.icon">
                            <svg v-if="confirmState.tone === 'primary'" class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9.88 9.88a3 3 0 114.24 4.24M12 8.25v.01M11.25 12h.75v4.5h.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <svg v-else class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.3 3.38c-.87 1.5.22 3.37 1.95 3.37h14.7c1.73 0 2.82-1.87 1.95-3.37L13.95 3.38c-.87-1.5-3.03-1.5-3.9 0L2.7 16.13zM12 15.75h.01" />
                            </svg>
                        </span>
                        <div class="min-w-0 flex-1">
                            <h2 id="confirm-dialog-title" class="font-display text-lg font-semibold text-navy">
                                {{ confirmState.title || t('confirm.title') }}
                            </h2>
                            <p id="confirm-dialog-message" class="mt-1.5 whitespace-pre-line text-sm leading-relaxed text-navy-muted">{{ confirmState.message }}</p>
                        </div>
                    </div>
                    <div class="mt-6 flex flex-wrap justify-end gap-2">
                        <button v-if="!confirmState.hideCancel" type="button" class="vx-btn vx-btn-outline vx-btn-sm" @click="answerConfirm(false)">{{ t('common.cancel') }}</button>
                        <button ref="confirmButton" type="button" class="vx-btn vx-btn-sm" :class="toneClasses.button" @click="answerConfirm(true)">
                            {{ confirmState.confirmLabel || t('confirm.ok') }}
                        </button>
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>
