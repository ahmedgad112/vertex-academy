<script setup>
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PasswordInput from '@/Components/PasswordInput.vue';
import { useLang } from '@/Composables/useLang';
import { useForm } from '@inertiajs/vue3';

const { t } = useLang();

const form = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

const updatePassword = () => {
    form.put(route('password.update'), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
        onError: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <section class="rounded-xl border border-navy/10 bg-white p-6">
        <p class="text-xs font-semibold uppercase tracking-[0.14em] text-teal rtl:tracking-normal">
            {{ t('portal.profile.password_title') }}
        </p>
        <h3 class="mt-1 font-display text-xl font-semibold text-navy">{{ t('portal.profile.password_title') }}</h3>
        <p class="mt-1 text-sm text-navy-muted">{{ t('portal.profile.password_lead') }}</p>

        <form class="mt-6 grid gap-4 sm:grid-cols-2" @submit.prevent="updatePassword">
            <div class="sm:col-span-2">
                <InputLabel for="current_password" :value="t('portal.profile.current_password')" />
                <PasswordInput
                    id="current_password"
                    v-model="form.current_password"
                    class="vx-input mt-1"
                    autocomplete="current-password"
                />
                <InputError class="mt-2" :message="form.errors.current_password" />
            </div>

            <div>
                <InputLabel for="password" :value="t('portal.profile.new_password')" />
                <PasswordInput id="password" v-model="form.password" class="vx-input mt-1" autocomplete="new-password" />
                <InputError class="mt-2" :message="form.errors.password" />
            </div>

            <div>
                <InputLabel for="password_confirmation" :value="t('portal.profile.confirm_password')" />
                <PasswordInput
                    id="password_confirmation"
                    v-model="form.password_confirmation"
                    class="vx-input mt-1"
                    autocomplete="new-password"
                />
                <InputError class="mt-2" :message="form.errors.password_confirmation" />
            </div>

            <div class="flex items-center gap-4 sm:col-span-2">
                <button
                    type="submit"
                    class="vx-btn vx-btn-sm vx-btn-solid"
                    :disabled="form.processing"
                >
                    {{ t('portal.profile.update_password') }}
                </button>
                <span v-if="form.recentlySuccessful" class="text-sm text-teal">{{ t('portal.profile.saved') }}</span>
            </div>
        </form>
    </section>
</template>
