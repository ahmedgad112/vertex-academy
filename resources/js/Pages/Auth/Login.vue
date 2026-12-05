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
            label: t(`portal.${portal}`),
            href: route(`${portal}.login`),
        })),
);
</script>

<template>
    <GuestLayout>
        <Head :title="t(`auth.login.title_${portal}`)" />

        <div class="mb-7 space-y-2">
            <p class="vx-mono-label">{{ t(`portal.${portal}`) }}</p>
            <h1 class="font-display text-3xl font-semibold leading-tight text-vx-ink">
                {{ t(`auth.login.heading_${portal}`) }}
            </h1>
            <p class="text-base leading-relaxed text-vx-muted">{{ t(`auth.login.lead_${portal}`) }}</p>
        </div>

        <div v-if="status" class="mb-4 text-sm font-medium text-vx-accent">
            {{ status }}
        </div>

        <form class="space-y-4" @submit.prevent="submit">
            <div>
                <InputLabel for="login" :value="isStudent ? t('auth.login.identifier') : t('auth.login.email')" />

                <input
                    id="login"
                    v-model="form.login"
                    :type="isStudent ? 'text' : 'email'"
                    class="vx-input mt-1 block"
                    required
                    autofocus
                    autocomplete="username"
                    :placeholder="isStudent ? t('auth.login.identifier_ph') : ''"
                />
                <p v-if="isStudent" class="mt-1.5 text-sm text-vx-muted">{{ t('auth.login.identifier_hint') }}</p>

                <InputError class="mt-2" :message="form.errors.login" />
            </div>

            <div>
                <InputLabel for="password" :value="t('auth.login.password')" />

                <PasswordInput
                    id="password"
                    v-model="form.password"
                    class="vx-input mt-1 block"
                    required
                    autocomplete="current-password"
                />

                <InputError class="mt-2" :message="form.errors.password" />
            </div>

            <label class="flex items-center">
                <Checkbox name="remember" v-model:checked="form.remember" />
                <span class="ms-2 text-sm text-vx-muted">{{ t('auth.login.remember') }}</span>
            </label>

            <button type="submit" class="vx-btn vx-btn-primary w-full" :class="{ 'opacity-50': form.processing }" :disabled="form.processing">
                {{ t('auth.login.submit') }}
            </button>

            <div class="flex flex-wrap items-center justify-between gap-2 text-sm">
                <Link
                    v-if="canResetPassword"
                    :href="route('password.request')"
                    class="text-vx-muted underline transition hover:text-vx-accent"
                >
                    {{ t('auth.login.forgot') }}
                </Link>

                <Link
                    v-if="canRegister"
                    :href="route('register')"
                    class="font-semibold text-vx-accent transition hover:text-vx-accent-hover"
                >
                    {{ t('auth.login.create_account') }}
                </Link>
            </div>
        </form>

        <div class="mt-8 border-t border-vx-line/30 pt-4 text-center text-sm text-vx-muted">
            <span>{{ t('auth.login.other_portals') }}</span>
            <template v-for="(other, index) in otherPortals" :key="other.portal">
                <span v-if="index > 0"> · </span>
                <Link :href="other.href" class="ms-1 font-semibold text-vx-accent transition hover:text-vx-accent-hover">
                    {{ other.label }}
                </Link>
            </template>
        </div>
    </GuestLayout>
</template>
