<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import { useLang } from '@/Composables/useLang';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineProps({
    status: {
        type: String,
    },
});

const { t } = useLang();

const form = useForm({
    email: '',
});

const submit = () => {
    form.post(route('password.email'));
};
</script>

<template>
    <GuestLayout>
        <Head :title="t('auth.login.forgot')" />

        <div class="space-y-2">
            <p class="vx-mono-label">{{ t('auth.login.title') }}</p>
            <h1 class="font-display text-2xl font-semibold leading-tight text-vx-ink sm:text-3xl">
                {{ t('auth.login.forgot') }}
            </h1>
            <p class="max-w-md text-sm leading-relaxed text-vx-muted sm:text-base">
                {{ t('auth.forgot.lead') }}
            </p>
        </div>

        <div
            v-if="status"
            class="mt-5 rounded-lg border border-vx-accent/25 bg-vx-accent/10 px-3.5 py-2.5 text-sm font-medium text-vx-accent"
        >
            {{ status }}
        </div>

        <form class="mt-7 space-y-5" @submit.prevent="submit">
            <div class="space-y-1.5">
                <InputLabel for="email" :value="t('auth.login.email')" />

                <input
                    id="email"
                    v-model="form.email"
                    type="email"
                    class="vx-input block"
                    required
                    autofocus
                    autocomplete="username"
                />

                <InputError :message="form.errors.email" />
            </div>

            <button
                type="submit"
                class="vx-btn vx-btn-primary w-full"
                :class="{ 'opacity-50': form.processing }"
                :disabled="form.processing"
            >
                {{ t('auth.forgot.submit') }}
            </button>

            <p class="text-center text-sm text-vx-muted">
                <Link :href="route('login')" class="font-semibold text-vx-accent transition hover:text-vx-accent-hover">
                    ← {{ t('auth.login.back_to_portals') }}
                </Link>
            </p>
        </form>
    </GuestLayout>
</template>
