<script setup>
import FlashMessage from '@/Components/FlashMessage.vue';
import PortalLayout from '@/Layouts/PortalLayout.vue';
import { useLang } from '@/Composables/useLang';
import { useStudentLinks } from '@/Composables/usePortalLinks';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';

const props = defineProps({
    course: Object,
    paymentSuccess: {
        type: Boolean,
        default: false,
    },
    declinedCardNumber: {
        type: String,
        default: '4000000000000002',
    },
});

const { t } = useLang();
const { links } = useStudentLinks();

/** @type {import('vue').Ref<'form' | 'processing' | 'success' | 'error'>} */
const phase = ref('form');
const localError = ref('');
let processingTimer = null;
let successTimer = null;

const form = useForm({
    card_number: '',
    cardholder_name: '',
    expiry: '',
    cvv: '',
});

const isBusy = computed(() => phase.value === 'processing' || form.processing || phase.value === 'success');

const digitsOnly = (value) => String(value || '').replace(/\D+/g, '');

const formatCardNumber = (value) => {
    const digits = digitsOnly(value).slice(0, 19);
    return digits.replace(/(\d{4})(?=\d)/g, '$1 ').trim();
};

const formatExpiry = (value) => {
    const digits = digitsOnly(value).slice(0, 4);
    if (digits.length <= 2) {
        return digits;
    }
    return `${digits.slice(0, 2)}/${digits.slice(2)}`;
};

const onCardNumberInput = (event) => {
    form.card_number = formatCardNumber(event.target.value);
};

const onExpiryInput = (event) => {
    form.expiry = formatExpiry(event.target.value);
};

const onCvvInput = (event) => {
    form.cvv = digitsOnly(event.target.value).slice(0, 4);
};

const clearTimers = () => {
    if (processingTimer) {
        clearTimeout(processingTimer);
        processingTimer = null;
    }
    if (successTimer) {
        clearTimeout(successTimer);
        successTimer = null;
    }
};

const goToCourse = () => {
    router.visit(route('student.courses.learn', props.course.slug));
};

const showSuccessThenRedirect = () => {
    phase.value = 'success';
    localError.value = '';
    clearTimers();
    successTimer = setTimeout(() => {
        goToCourse();
    }, 1800);
};

const validateLocally = () => {
    const digits = digitsOnly(form.card_number);
    if (digits.length < 13 || digits.length > 19 || !digits.startsWith('4')) {
        return t('student.checkout.errors.visa_only');
    }
    if (!form.cardholder_name.trim()) {
        return t('student.checkout.errors.cardholder');
    }
    if (!/^(0[1-9]|1[0-2])\/\d{2}$/.test(form.expiry.trim())) {
        return t('student.checkout.errors.expiry');
    }
    if (!/^\d{3,4}$/.test(form.cvv)) {
        return t('student.checkout.errors.cvv');
    }
    return '';
};

const submitPayment = () => {
    if (isBusy.value) {
        return;
    }

    localError.value = '';
    form.clearErrors();

    const validationError = validateLocally();
    if (validationError) {
        phase.value = 'error';
        localError.value = validationError;
        return;
    }

    phase.value = 'processing';

    processingTimer = setTimeout(() => {
        processingTimer = null;

        if (digitsOnly(form.card_number) === digitsOnly(props.declinedCardNumber)) {
            phase.value = 'error';
            localError.value = t('student.checkout.errors.declined');
            return;
        }

        form.post(route('student.courses.pay', props.course.slug), {
            preserveScroll: true,
            onError: () => {
                phase.value = 'error';
                localError.value = form.errors.card_number
                    || form.errors.cardholder_name
                    || form.errors.expiry
                    || form.errors.cvv
                    || t('student.checkout.errors.declined');
            },
            onSuccess: () => {
                showSuccessThenRedirect();
            },
        });
    }, 1600);
};

const cancelPayment = () => {
    if (phase.value === 'success') {
        return;
    }

    clearTimers();

    if (phase.value === 'processing') {
        phase.value = 'error';
        localError.value = t('student.checkout.errors.cancelled');
        return;
    }

    router.visit(route('student.courses.show', props.course.slug));
};

onMounted(() => {
    if (props.paymentSuccess || props.course?.enrollment?.unlocked) {
        if (props.paymentSuccess) {
            showSuccessThenRedirect();
        }
    }
});

watch(
    () => props.paymentSuccess,
    (value) => {
        if (value) {
            showSuccessThenRedirect();
        }
    },
);

onBeforeUnmount(() => {
    clearTimers();
});
</script>

<template>
    <Head :title="t('student.checkout.title')" />

    <PortalLayout portal="student" :title="t('portal.learner')" :links="links">
        <template #header>
            <div>
                <p class="vx-mono-label">{{ t('student.checkout.secure_label') }}</p>
                <h2 class="mt-1 font-display text-3xl font-semibold text-vx-ink">{{ t('student.checkout.title') }}</h2>
            </div>
        </template>

        <div class="px-4 py-8 sm:px-6 lg:px-8">
            <FlashMessage />

            <div class="mx-auto grid max-w-4xl gap-6 lg:grid-cols-[1fr_1.1fr]">
                <aside class="vx-card h-fit space-y-4 p-6">
                    <p class="vx-mono-label">{{ course.type_label }}</p>
                    <h3 class="font-display text-2xl font-semibold text-vx-ink">{{ course.title }}</h3>
                    <p v-if="course.summary" class="text-sm text-vx-muted">{{ course.summary }}</p>
                    <div class="flex items-center justify-between border-t border-vx-line/20 pt-4">
                        <span class="text-sm text-vx-muted">{{ t('student.checkout.total') }}</span>
                        <span class="font-display text-3xl font-semibold text-vx-ink">{{ course.price_label }}</span>
                    </div>
                    <p class="text-xs text-vx-muted">{{ t('student.checkout.note') }}</p>
                </aside>

                <section class="overflow-hidden rounded-2xl border border-[#1A1F71]/15 bg-white shadow-[0_18px_50px_-28px_rgba(26,31,113,0.55)]">
                    <div class="flex items-center justify-between bg-gradient-to-r from-[#1A1F71] to-[#1434CB] px-5 py-4 text-white">
                        <div>
                            <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-white/70">
                                {{ t('student.checkout.visa_checkout') }}
                            </p>
                            <p class="mt-1 text-sm text-white/90">{{ t('student.checkout.visa_secure') }}</p>
                        </div>
                        <div class="flex h-10 w-16 items-center justify-center rounded-md bg-white px-2" aria-hidden="true">
                            <svg viewBox="0 0 64 22" class="h-5 w-12" role="img">
                                <title>Visa</title>
                                <rect width="64" height="22" rx="3" fill="#fff" />
                                <text
                                    x="8"
                                    y="16"
                                    fill="#1A1F71"
                                    font-family="Arial, Helvetica, sans-serif"
                                    font-size="14"
                                    font-weight="700"
                                    font-style="italic"
                                >
                                    Visa
                                </text>
                            </svg>
                        </div>
                    </div>

                    <div class="p-6">
                        <div
                            v-if="phase === 'success'"
                            class="flex flex-col items-center justify-center gap-3 py-10 text-center"
                            role="status"
                        >
                            <div class="flex h-14 w-14 items-center justify-center rounded-full bg-emerald-100 text-2xl text-emerald-700">
                                ✓
                            </div>
                            <h4 class="font-display text-2xl font-semibold text-vx-ink">{{ t('student.checkout.success_title') }}</h4>
                            <p class="max-w-sm text-sm text-vx-muted">{{ t('student.checkout.success_body') }}</p>
                        </div>

                        <div
                            v-else-if="phase === 'processing'"
                            class="flex flex-col items-center justify-center gap-4 py-12 text-center"
                            role="status"
                        >
                            <div
                                class="h-10 w-10 animate-spin rounded-full border-2 border-[#1A1F71]/20 border-t-[#1A1F71]"
                                aria-hidden="true"
                            />
                            <div>
                                <p class="font-display text-xl font-semibold text-vx-ink">{{ t('student.checkout.processing_title') }}</p>
                                <p class="mt-1 text-sm text-vx-muted">{{ t('student.checkout.processing_body') }}</p>
                            </div>
                            <button type="button" class="text-sm text-vx-muted underline hover:text-vx-accent" @click="cancelPayment">
                                {{ t('student.checkout.cancel') }}
                            </button>
                        </div>

                        <form v-else class="space-y-4" @submit.prevent="submitPayment">
                            <div
                                v-if="localError || Object.keys(form.errors).length"
                                class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"
                                role="alert"
                            >
                                {{ localError || form.errors.card_number || form.errors.cardholder_name || form.errors.expiry || form.errors.cvv }}
                            </div>

                            <label class="block text-sm">
                                <span class="mb-1.5 block text-xs font-semibold text-vx-muted">{{ t('student.checkout.card_number') }}</span>
                                <input
                                    :value="form.card_number"
                                    type="text"
                                    inputmode="numeric"
                                    autocomplete="cc-number"
                                    maxlength="23"
                                    class="w-full rounded-xl border-vx-line/30 bg-vx-canvas/40 py-3 font-mono text-sm tracking-wider text-vx-ink shadow-sm"
                                    :placeholder="t('student.checkout.card_number_placeholder')"
                                    dir="ltr"
                                    :disabled="isBusy"
                                    @input="onCardNumberInput"
                                >
                            </label>

                            <label class="block text-sm">
                                <span class="mb-1.5 block text-xs font-semibold text-vx-muted">{{ t('student.checkout.cardholder') }}</span>
                                <input
                                    v-model="form.cardholder_name"
                                    type="text"
                                    autocomplete="cc-name"
                                    class="w-full rounded-xl border-vx-line/30 bg-vx-canvas/40 py-3 text-sm text-vx-ink shadow-sm"
                                    :placeholder="t('student.checkout.cardholder_placeholder')"
                                    :disabled="isBusy"
                                >
                            </label>

                            <div class="grid grid-cols-2 gap-3">
                                <label class="block text-sm">
                                    <span class="mb-1.5 block text-xs font-semibold text-vx-muted">{{ t('student.checkout.expiry') }}</span>
                                    <input
                                        :value="form.expiry"
                                        type="text"
                                        inputmode="numeric"
                                        autocomplete="cc-exp"
                                        maxlength="5"
                                        class="w-full rounded-xl border-vx-line/30 bg-vx-canvas/40 py-3 font-mono text-sm text-vx-ink shadow-sm"
                                        :placeholder="t('student.checkout.expiry_placeholder')"
                                        dir="ltr"
                                        :disabled="isBusy"
                                        @input="onExpiryInput"
                                    >
                                </label>
                                <label class="block text-sm">
                                    <span class="mb-1.5 block text-xs font-semibold text-vx-muted">{{ t('student.checkout.cvv') }}</span>
                                    <input
                                        :value="form.cvv"
                                        type="password"
                                        inputmode="numeric"
                                        autocomplete="cc-csc"
                                        maxlength="4"
                                        class="w-full rounded-xl border-vx-line/30 bg-vx-canvas/40 py-3 font-mono text-sm text-vx-ink shadow-sm"
                                        :placeholder="t('student.checkout.cvv_placeholder')"
                                        dir="ltr"
                                        :disabled="isBusy"
                                        @input="onCvvInput"
                                    >
                                </label>
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-vx-line/20 pt-4">
                                <button type="button" class="text-sm text-vx-muted underline hover:text-vx-accent" @click="cancelPayment">
                                    {{ t('student.checkout.cancel') }}
                                </button>
                                <button
                                    type="submit"
                                    class="vx-btn vx-btn-primary min-w-[10rem]"
                                    :class="{ 'opacity-50': isBusy }"
                                    :disabled="isBusy"
                                >
                                    {{ t('student.checkout.pay') }}
                                </button>
                            </div>

                            <p class="text-[11px] leading-relaxed text-vx-muted">
                                {{ t('student.checkout.demo_disclaimer') }}
                            </p>
                        </form>
                    </div>
                </section>
            </div>

            <div class="mx-auto mt-4 max-w-4xl">
                <Link :href="route('student.courses.show', course.slug)" class="text-sm text-vx-muted underline hover:text-vx-accent">
                    {{ t('student.checkout.back') }}
                </Link>
            </div>
        </div>
    </PortalLayout>
</template>
