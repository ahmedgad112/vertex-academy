<script setup>
import Checkbox from '@/Components/Checkbox.vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PasswordInput from '@/Components/PasswordInput.vue';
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

const otherPortals = computed(() =>
    ['student', 'instructor', 'admin']
        .filter((portal) => portal !== props.portal)
        .map((portal) => ({
            portal,
            label: portalLabel(portal),
            href: route(`${portal}.login`),
        })),
);
</script>

<template>
    <GuestLayout>
        <Head :title="t(`auth.login.title_${localePortal}`)" />

        <div class="space-y-2">
            <p class="vx-mono-label">{{ portalLabel(portal) }}</p>
            <h1 class="font-display text-2xl font-semibold leading-tight text-vx-ink sm:text-3xl">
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

        <div
            v-if="canRegister"
            class="mt-6 flex flex-col items-stretch gap-3 rounded-xl border border-vx-line/25 bg-vx-surface/70 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-5"
        >
            <p class="text-sm text-vx-muted">{{ t('auth.login.no_account') }}</p>
            <Link :href="route('register')" class="vx-btn vx-btn-sm vx-btn-primary shrink-0">
                {{ t('auth.login.enroll') }}
            </Link>
        </div>

        <div class="mt-7 border-t border-vx-line/25 pt-5">
            <p class="text-center text-xs font-medium uppercase tracking-[0.14em] text-vx-muted rtl:tracking-normal">
                {{ t('auth.login.other_portals') }}
            </p>
            <div class="mt-3 grid grid-cols-1 gap-2 sm:grid-cols-2">
                <Link
                    v-for="other in otherPortals"
                    :key="other.portal"
                    :href="other.href"
                    class="vx-btn vx-btn-outline w-full"
                >
                    {{ other.label }}
                </Link>
            </div>
            <div class="mt-3 text-center">
                <Link
                    :href="route('login')"
                    class="text-sm font-medium text-vx-muted transition hover:text-vx-accent"
                >
                    ← {{ t('auth.login.back_to_portals') }}
                </Link>
            </div>
        </div>
    </GuestLayout>
</template>
