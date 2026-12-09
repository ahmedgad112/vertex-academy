<script setup>
import Checkbox from '@/Components/Checkbox.vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PasswordInput from '@/Components/PasswordInput.vue';
import RolePicker from '@/Components/RolePicker.vue';
import { useLang } from '@/Composables/useLang';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    portal: {
        type: String,
        required: true,
    },
    canResetPassword: {
        type: Boolean,
    },
    canRegister: {
        type: Boolean,
    },
    status: {
        type: String,
    },
    googleEnabled: {
        type: Boolean,
        default: false,
    },
});

const { t } = useLang();

const isStudent = computed(() => props.portal === 'student');

const localePortal = computed(() => (props.portal === 'student' ? 'learner' : props.portal));

const portalLabel = (portal) => t(`portal.${portal === 'student' ? 'learner' : portal}`);

const form = useForm({
    login: '',
    password: '',
    remember: false,
});

const submit = () => {
    form.post(route(`${props.portal}.login`), {
        onFinish: () => form.reset('password'),
    });
};

</script>

<template>
    <GuestLayout>
        <Head :title="t(`auth.login.title_${localePortal}`)" />

        <RolePicker :active="portal" />

        <div class="mt-8 space-y-2">
            <p class="eyebrow">{{ portalLabel(portal) }}</p>
            <h1 class="font-display text-3xl font-semibold leading-tight text-vx-ink sm:text-4xl">
                {{ t(`auth.login.heading_${localePortal}`) }}
            </h1>
            <p class="max-w-md text-sm leading-relaxed text-vx-muted sm:text-base">
                {{ t(`auth.login.lead_${localePortal}`) }}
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
                <InputLabel for="login" :value="isStudent ? t('auth.login.identifier') : t('auth.login.email')" />

                <input
                    id="login"
                    v-model="form.login"
                    :type="isStudent ? 'text' : 'email'"
                    class="vx-input block"
                    required
                    autofocus
                    autocomplete="username"
                    :placeholder="isStudent ? t('auth.login.identifier_ph') : ''"
                />
                <p v-if="isStudent" class="text-sm leading-relaxed text-vx-muted">
                    {{ t('auth.login.identifier_hint') }}
                </p>

                <InputError :message="form.errors.login" />
            </div>

            <div class="space-y-1.5">
                <InputLabel for="password" :value="t('auth.login.password')" />

                <PasswordInput
                    id="password"
                    v-model="form.password"
                    class="vx-input block"
                    required
                    autocomplete="current-password"
                />

                <InputError :message="form.errors.password" />
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3">
                <label class="inline-flex items-center gap-2">
                    <Checkbox name="remember" v-model:checked="form.remember" />
                    <span class="text-sm text-vx-muted">{{ t('auth.login.remember') }}</span>
                </label>

                <Link
                    v-if="canResetPassword"
                    :href="route('password.request')"
                    class="text-sm font-medium text-vx-muted transition hover:text-vx-accent"
                >
                    {{ t('auth.login.forgot') }}
                </Link>
            </div>

            <button
                type="submit"
                class="vx-btn vx-btn-primary w-full"
                :class="{ 'opacity-50': form.processing }"
                :disabled="form.processing"
            >
                {{ t('auth.login.submit') }}
            </button>
        </form>

        <template v-if="googleEnabled">
            <div class="my-6 flex items-center gap-3 text-xs font-medium uppercase tracking-wider text-vx-muted rtl:tracking-normal">
                <span class="h-px flex-1 bg-vx-line/30" />
                {{ t('auth.google.or') }}
                <span class="h-px flex-1 bg-vx-line/30" />
            </div>
            <a :href="route('auth.google')" class="vx-btn w-full gap-3 border border-vx-line/40 bg-vx-surface text-vx-ink hover:border-vx-accent/60">
                <svg class="h-5 w-5" viewBox="0 0 48 48" aria-hidden="true">
                    <path fill="#FFC107" d="M43.6 20.5H42V20H24v8h11.3C33.7 32.7 29.2 36 24 36c-6.6 0-12-5.4-12-12s5.4-12 12-12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 12.9 4 4 12.9 4 24s8.9 20 20 20 20-8.9 20-20c0-1.3-.1-2.4-.4-3.5z" />
                    <path fill="#FF3D00" d="M6.3 14.7l6.6 4.8C14.7 15.1 19 12 24 12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 16.3 4 9.7 8.3 6.3 14.7z" />
                    <path fill="#4CAF50" d="M24 44c5.2 0 9.9-2 13.4-5.2l-6.2-5.2C29.2 35.1 26.7 36 24 36c-5.2 0-9.6-3.3-11.3-8l-6.5 5C9.5 39.6 16.2 44 24 44z" />
                    <path fill="#1976D2" d="M43.6 20.5H42V20H24v8h11.3c-.8 2.2-2.2 4.2-4.1 5.6l6.2 5.2C37 39.2 44 34 44 24c0-1.3-.1-2.4-.4-3.5z" />
                </svg>
                {{ t('auth.google.continue') }}
            </a>
        </template>

        <div
            v-if="canRegister"
            class="mt-6 flex flex-col items-stretch gap-3 rounded-xl border border-vx-line/25 bg-vx-surface/70 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-5"
        >
            <p class="text-sm text-vx-muted">{{ t('auth.login.no_account') }}</p>
            <Link :href="route('register')" class="vx-btn vx-btn-sm vx-btn-primary shrink-0">
                {{ t('auth.login.enroll') }}
            </Link>
        </div>

    </GuestLayout>
</template>
