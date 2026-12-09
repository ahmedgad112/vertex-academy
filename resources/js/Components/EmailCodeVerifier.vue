<script setup>
import CodeInput from '@/Components/CodeInput.vue';
import InputError from '@/Components/InputError.vue';
import { useLang } from '@/Composables/useLang';
import { computed, ref } from 'vue';

/**
 * Email field of the enrol form with its "confirm your email" step: send a 6-digit code,
 * type it in, and the email is marked as confirmed for this browser session.
 */
const email = defineModel({ type: String, default: '' });
const verified = defineModel('verified', { type: Boolean, default: false });

const props = defineProps({
    label: { type: String, required: true },
    error: { type: String, default: null },
    codeLength: { type: Number, default: 6 },
});

const { t } = useLang();

const code = ref('');
const codeSent = ref(false);
const sending = ref(false);
const checking = ref(false);
const message = ref(null);
const emailError = ref(null);
const codeError = ref(null);

const looksLikeEmail = computed(() => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value.trim()));

const firstError = (error, field) => error.response?.data?.errors?.[field]?.[0] || error.response?.data?.message || t('auth.enrol.code.send_failed');

const sendCode = async () => {
    if (sending.value || !looksLikeEmail.value) {
        emailError.value = looksLikeEmail.value ? null : t('auth.enrol.code.email_first');

        return;
    }

    sending.value = true;
    emailError.value = null;
    codeError.value = null;

    try {
        const { data } = await window.axios.post(route('register.email-code.send'), { email: email.value });
        codeSent.value = true;
        code.value = '';
        message.value = data.message;
    } catch (error) {
        emailError.value = firstError(error, 'email');
    } finally {
        sending.value = false;
    }
};

const checkCode = async () => {
    if (checking.value) {
        return;
    }

    if (code.value.length < props.codeLength) {
        codeError.value = t('auth.otp.enter_full_code', { count: props.codeLength });

        return;
    }

    checking.value = true;
    codeError.value = null;

    try {
        const { data } = await window.axios.post(route('register.email-code.verify'), { email: email.value, code: code.value });
        verified.value = true;
        codeSent.value = false;
        message.value = data.message;
    } catch (error) {
        codeError.value = firstError(error, 'code');
        code.value = '';
    } finally {
        checking.value = false;
    }
};

const changeEmail = () => {
    verified.value = false;
    codeSent.value = false;
    code.value = '';
    message.value = null;
};
</script>

<template>
    <div>
        <label for="email" class="block text-sm font-medium text-vx-ink">{{ label }} <span class="text-vx-accent">*</span></label>
        <div class="mt-1.5 flex flex-col gap-2 sm:flex-row">
            <div class="relative flex-1">
                <input
                    id="email"
                    v-model="email"
                    type="email"
                    dir="ltr"
                    class="vx-input"
                    :class="{ 'pe-10': verified }"
                    :readonly="verified"
                    required
                    autocomplete="email"
                    @keydown.enter.prevent="sendCode"
                />
                <svg v-if="verified" class="absolute end-3 top-1/2 h-5 w-5 -translate-y-1/2 text-emerald-500" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" /></svg>
            </div>
            <button v-if="verified" type="button" class="vx-btn vx-btn-outline shrink-0" @click="changeEmail">{{ t('auth.enrol.code.change') }}</button>
            <button v-else type="button" class="vx-btn vx-btn-primary shrink-0" :class="{ 'opacity-50': sending }" :disabled="sending" @click="sendCode">
                {{ sending ? t('auth.enrol.code.sending') : codeSent ? t('auth.otp.resend') : t('auth.enrol.code.send') }}
            </button>
        </div>
        <InputError class="mt-1.5" :message="emailError || error" />

        <p v-if="verified" class="mt-1.5 text-sm font-medium text-emerald-600 dark:text-emerald-400">{{ t('auth.enrol.code.verified') }}</p>
        <p v-else-if="!codeSent" class="mt-1.5 text-xs text-vx-muted">{{ t('auth.enrol.code.hint') }}</p>

        <div v-if="codeSent && !verified" class="mt-3 space-y-3 rounded-xl border border-vx-accent/30 bg-vx-accent/5 p-4">
            <p class="text-sm text-vx-ink">{{ message }}</p>
            <CodeInput v-model="code" :length="codeLength" :invalid="!!codeError" @complete="checkCode" />
            <InputError class="text-center" :message="codeError" />
            <button type="button" class="vx-btn vx-btn-primary w-full" :class="{ 'opacity-50': checking }" :disabled="checking" @click="checkCode">
                {{ checking ? t('auth.enrol.code.checking') : t('auth.otp.verify') }}
            </button>
        </div>
    </div>
</template>
