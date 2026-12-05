<script setup>
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import Modal from '@/Components/Modal.vue';
import PasswordInput from '@/Components/PasswordInput.vue';
import { useLang } from '@/Composables/useLang';
import { useForm } from '@inertiajs/vue3';
import { nextTick, ref } from 'vue';

const { t } = useLang();

const confirmingUserDeletion = ref(false);
const passwordInput = ref(null);

const form = useForm({
    password: '',
});

const confirmUserDeletion = () => {
    confirmingUserDeletion.value = true;

    nextTick(() => passwordInput.value?.focus?.());
};

const deleteUser = () => {
    form.delete(route('profile.destroy'), {
        preserveScroll: true,
        onSuccess: () => closeModal(),
        onError: () => passwordInput.value?.focus?.(),
        onFinish: () => form.reset(),
    });
};

const closeModal = () => {
    confirmingUserDeletion.value = false;
    form.clearErrors();
    form.reset();
};
</script>

<template>
    <section class="rounded-xl border border-red-200/80 bg-white p-6">
        <p class="text-xs font-semibold uppercase tracking-[0.14em] text-red-600 rtl:tracking-normal">
            {{ t('portal.profile.delete_eyebrow') }}
        </p>
        <h3 class="mt-1 font-display text-xl font-semibold text-navy">{{ t('portal.profile.delete_title') }}</h3>
        <p class="mt-1 text-sm text-navy-muted">{{ t('portal.profile.delete_lead') }}</p>

        <button
            type="button"
            class="mt-6 inline-flex rounded-md border border-red-200 bg-red-50 px-4 py-2 text-xs font-semibold uppercase tracking-[0.14em] text-red-700 transition hover:bg-red-100"
            @click="confirmUserDeletion"
        >
            {{ t('portal.profile.delete_button') }}
        </button>

        <Modal :show="confirmingUserDeletion" @close="closeModal">
            <div class="p-6">
                <h2 class="font-display text-xl font-semibold text-navy">
                    {{ t('portal.profile.delete_confirm_title') }}
                </h2>
                <p class="mt-2 text-sm text-navy-muted">
                    {{ t('portal.profile.delete_confirm_lead') }}
                </p>

                <div class="mt-6">
                    <InputLabel for="password" :value="t('portal.profile.current_password')" class="sr-only" />
                    <PasswordInput
                        id="password"
                        ref="passwordInput"
                        v-model="form.password"
                        class="vx-input mt-1 w-full sm:w-3/4"
                        :placeholder="t('portal.profile.current_password')"
                        @keyup.enter="deleteUser"
                    />
                    <InputError :message="form.errors.password" class="mt-2" />
                </div>

                <div class="mt-6 flex justify-end gap-3">
                    <button
                        type="button"
                        class="inline-flex rounded-md border border-navy/15 px-4 py-2 text-xs font-semibold uppercase tracking-[0.14em] text-navy"
                        @click="closeModal"
                    >
                        {{ t('applicants.close') }}
                    </button>
                    <button
                        type="button"
                        class="inline-flex rounded-md bg-red-700 px-4 py-2 text-xs font-semibold uppercase tracking-[0.14em] text-white disabled:opacity-50"
                        :disabled="form.processing"
                        @click="deleteUser"
                    >
                        {{ t('portal.profile.delete_button') }}
                    </button>
                </div>
            </div>
        </Modal>
    </section>
</template>
