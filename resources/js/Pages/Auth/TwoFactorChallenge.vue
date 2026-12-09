<script setup>
import CodeInput from '@/Components/CodeInput.vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import { useLang } from '@/Composables/useLang';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

const { t } = useLang();

const useRecovery = ref(false);

const form = useForm({
    code: '',
    recovery_code: '',
});

const submit = () => {
    form.transform((data) => (useRecovery.value ? { recovery_code: data.recovery_code } : { code: data.code })).post(route('two-factor.login.store'), {
        onError: () => form.reset('code'),
    });
};

const toggle = () => {
    useRecovery.value = !useRecovery.value;
    form.clearErrors();
    form.reset();
};
</script>

<template>
    <GuestLayout>
        <Head :title="t('auth.two_factor.title')" />

        <div class="space-y-2">
            <p class="eyebrow">{{ t('auth.two_factor.eyebrow') }}</p>
            <h1 class="font-display text-2xl font-semibold leading-tight text-vx-ink sm:text-3xl">{{ t('auth.two_factor.title') }}</h1>
            <p class="max-w-md text-sm leading-relaxed text-vx-muted sm:text-base">
                {{ useRecovery ? t('auth.two_factor.recovery_lead') : t('auth.two_factor.challenge_lead') }}
            </p>
        </div>

        <form class="mt-7 space-y-5" @submit.prevent="submit">
            <div v-if="!useRecovery" class="space-y-2">
                <CodeInput v-model="form.code" :invalid="!!form.errors.code" @complete="submit" />
                <InputError class="text-center" :message="form.errors.code" />
            </div>
            <div v-else class="space-y-1.5">
                <input v-model="form.recovery_code" type="text" dir="ltr" class="vx-input block text-center font-mono uppercase tracking-widest" autocomplete="one-time-code" placeholder="XXXXX-XXXXX" autofocus />
                <InputError :message="form.errors.recovery_code" />
            </div>

            <button type="submit" class="vx-btn vx-btn-primary w-full" :class="{ 'opacity-50': form.processing }" :disabled="form.processing">
                {{ t('auth.two_factor.verify') }}
            </button>

            <div class="flex flex-wrap items-center justify-between gap-3 text-sm">
                <button type="button" class="font-semibold text-vx-accent transition hover:text-vx-accent-hover" @click="toggle">
                    {{ useRecovery ? t('auth.two_factor.use_app') : t('auth.two_factor.use_recovery') }}
                </button>
                <Link :href="route('login')" class="text-vx-muted transition hover:text-vx-accent">{{ t('auth.login.back_to_portals') }}</Link>
            </div>
        </form>
    </GuestLayout>
</template>
