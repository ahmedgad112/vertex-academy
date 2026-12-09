<script setup>
import CodeInput from '@/Components/CodeInput.vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PasswordInput from '@/Components/PasswordInput.vue';
import { useLang } from '@/Composables/useLang';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
    email: { type: String, required: true },
    status: { type: String, default: null },
    codeLength: { type: Number, default: 6 },
});

const { t } = useLang();

const form = useForm({
    code: '',
    password: '',
    password_confirmation: '',
});

const resend = useForm({ email: props.email });

const submit = () => {
    form.post(route('password.store'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
        onError: (errors) => {
            if (errors.code) {
                form.reset('code');
            }
        },
    });
};

const sendAgain = () => resend.post(route('password.email'), { preserveScroll: true });
</script>

<template>
    <GuestLayout>
        <Head :title="t('auth.reset.title')" />

        <div class="space-y-2">
            <p class="eyebrow">{{ t('auth.login.forgot') }}</p>
            <h1 class="font-display text-2xl font-semibold leading-tight text-vx-ink sm:text-3xl">{{ t('auth.otp.heading') }}</h1>
            <p class="max-w-md text-sm leading-relaxed text-vx-muted sm:text-base">
                {{ t('auth.otp.lead') }} <span class="font-semibold text-vx-ink" dir="ltr">{{ email }}</span>
            </p>
        </div>

        <div v-if="status" class="mt-5 rounded-lg border border-vx-accent/25 bg-vx-accent/10 px-3.5 py-2.5 text-sm font-medium text-vx-accent">
            {{ status }}
        </div>

        <form class="mt-7 space-y-5" @submit.prevent="submit">
            <div class="space-y-2">
                <InputLabel :value="t('auth.otp.code')" class="text-center" />
                <CodeInput v-model="form.code" :length="codeLength" :invalid="!!form.errors.code" />
                <InputError class="text-center" :message="form.errors.code" />
            </div>

            <div class="space-y-1.5">
                <InputLabel for="password" :value="t('auth.otp.new_password')" />
                <PasswordInput id="password" v-model="form.password" class="vx-input block" required autocomplete="new-password" />
                <InputError :message="form.errors.password" />
            </div>

            <div class="space-y-1.5">
                <InputLabel for="password_confirmation" :value="t('auth.register.password_confirm')" />
                <PasswordInput id="password_confirmation" v-model="form.password_confirmation" class="vx-input block" required autocomplete="new-password" />
                <InputError :message="form.errors.password_confirmation" />
            </div>

            <button type="submit" class="vx-btn vx-btn-primary w-full" :class="{ 'opacity-50': form.processing }" :disabled="form.processing || form.code.length < codeLength">
                {{ t('auth.reset.submit') }}
            </button>

            <div class="flex flex-wrap items-center justify-between gap-3 text-sm">
                <button type="button" class="font-semibold text-vx-accent transition hover:text-vx-accent-hover disabled:opacity-50" :disabled="resend.processing" @click="sendAgain">
                    {{ t('auth.otp.resend') }}
                </button>
                <Link :href="route('password.request')" class="text-vx-muted transition hover:text-vx-accent">{{ t('auth.otp.change_email') }}</Link>
            </div>
            <InputError :message="resend.errors.email" />
        </form>
    </GuestLayout>
</template>
