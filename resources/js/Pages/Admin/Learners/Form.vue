<script setup>
import AppButton from '@/Components/AppButton.vue';
import PortalLayout from '@/Layouts/PortalLayout.vue';
import { useAdminLinks } from '@/Composables/useAdminLinks';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PasswordInput from '@/Components/PasswordInput.vue';
import TextInput from '@/Components/TextInput.vue';
import { useLang } from '@/Composables/useLang';
import { Head, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    learner: { type: Object, default: null },
});

const { t } = useLang();
const { links } = useAdminLinks();
const isEditing = computed(() => !!props.learner);

const form = useForm({
    name: props.learner?.name || '',
    email: props.learner?.email || '',
    password: '',
    password_confirmation: '',
    is_active: props.learner?.is_active ?? true,
    academic_id: props.learner?.academic_id || '',
    id_passport: props.learner?.id_passport || '',
    phone: props.learner?.phone || '',
    affiliation: props.learner?.affiliation || '',
    country: props.learner?.country || '',
    governorate: props.learner?.governorate || '',
    date_of_birth: props.learner?.date_of_birth || '',
    certificates_note: props.learner?.certificates_note || '',
});

const submit = () => {
    if (isEditing.value) {
        form.put(route('admin.learners.update', props.learner.id));
        return;
    }

    form.post(route('admin.learners.store'));
};
</script>

<template>
    <Head :title="isEditing ? t('admin.learners.edit_head') : t('admin.learners.create_head')" />

    <PortalLayout portal="admin" :title="t('portal.admin')" :links="links">
        <template #header>
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-gold-muted">
                    {{ t('portal.section.users') }}
                </p>
                <h2 class="mt-1 font-display text-3xl font-semibold text-navy">
                    {{ isEditing ? t('admin.learners.edit_title') : t('admin.learners.create_title') }}
                </h2>
                <p class="mt-2 max-w-2xl text-sm text-navy-muted">
                    {{ isEditing ? t('admin.learners.edit_lead') : t('admin.learners.create_lead') }}
                </p>
            </div>
        </template>

        <div class="px-4 py-8 sm:px-6 lg:px-8">
            <form class="max-w-3xl space-y-4 border border-navy/10 bg-white p-6" @submit.prevent="submit">
                <div>
                    <InputLabel for="name" :value="t('admin.users.full_name')" />
                    <TextInput id="name" v-model="form.name" class="mt-1 block w-full" required />
                    <InputError class="mt-2" :message="form.errors.name" />
                </div>

                <div>
                    <InputLabel for="email" :value="t('admin.learners.col.email')" />
                    <TextInput id="email" type="email" v-model="form.email" class="mt-1 block w-full" required />
                    <InputError class="mt-2" :message="form.errors.email" />
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <InputLabel for="academic_id" :value="t('admin.learners.col.academic_id')" />
                        <TextInput
                            id="academic_id"
                            v-model="form.academic_id"
                            class="mt-1 block w-full font-mono"
                            :required="isEditing"
                            :placeholder="isEditing ? '' : t('admin.learners.academic_id_ph')"
                        />
                        <p v-if="!isEditing" class="mt-1 text-xs text-navy-muted">{{ t('admin.learners.academic_id_hint') }}</p>
                        <InputError class="mt-2" :message="form.errors.academic_id" />
                    </div>
                    <div>
                        <InputLabel for="is_active" :value="t('admin.users.col.status')" />
                        <select
                            id="is_active"
                            v-model="form.is_active"
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-navy focus:ring-navy"
                        >
                            <option :value="true">{{ t('applicants.active') }}</option>
                            <option :value="false">{{ t('applicants.inactive') }}</option>
                        </select>
                        <InputError class="mt-2" :message="form.errors.is_active" />
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <InputLabel
                            for="password"
                            :value="isEditing ? t('admin.users.new_password_optional') : t('admin.users.password')"
                        />
                        <PasswordInput
                            id="password"
                            v-model="form.password"
                            class="mt-1 block w-full"
                            :required="!isEditing"
                            autocomplete="new-password"
                        />
                        <InputError class="mt-2" :message="form.errors.password" />
                    </div>
                    <div>
                        <InputLabel for="password_confirmation" :value="t('admin.users.confirm_password')" />
                        <PasswordInput
                            id="password_confirmation"
                            v-model="form.password_confirmation"
                            class="mt-1 block w-full"
                            :required="!isEditing"
                            autocomplete="new-password"
                        />
                    </div>
                </div>

                <div class="space-y-4 border-t border-navy/10 pt-4">
                    <p class="text-xs font-semibold uppercase tracking-[0.16em] text-teal">
                        {{ t('admin.learners.profile_section') }}
                    </p>
                    <div>
                        <InputLabel for="id_passport" :value="t('applicants.id_passport')" />
                        <TextInput id="id_passport" v-model="form.id_passport" class="mt-1 block w-full" required />
                        <InputError class="mt-2" :message="form.errors.id_passport" />
                    </div>
                    <div>
                        <InputLabel for="affiliation" :value="t('applicants.affiliation')" />
                        <TextInput id="affiliation" v-model="form.affiliation" class="mt-1 block w-full" required />
                        <InputError class="mt-2" :message="form.errors.affiliation" />
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <InputLabel for="phone" :value="t('applicants.phone')" />
                            <TextInput id="phone" v-model="form.phone" class="mt-1 block w-full" />
                            <InputError class="mt-2" :message="form.errors.phone" />
                        </div>
                        <div>
                            <InputLabel for="country" :value="t('applicants.country')" />
                            <TextInput id="country" v-model="form.country" class="mt-1 block w-full" />
                            <InputError class="mt-2" :message="form.errors.country" />
                        </div>
                        <div>
                            <InputLabel for="governorate" :value="t('admin.learners.col.governorate')" />
                            <TextInput id="governorate" v-model="form.governorate" class="mt-1 block w-full" />
                            <InputError class="mt-2" :message="form.errors.governorate" />
                        </div>
                        <div>
                            <InputLabel for="date_of_birth" :value="t('admin.learners.col.date_of_birth')" />
                            <TextInput id="date_of_birth" type="date" v-model="form.date_of_birth" class="mt-1 block w-full" />
                            <InputError class="mt-2" :message="form.errors.date_of_birth" />
                        </div>
                    </div>
                    <div>
                        <InputLabel for="certificates_note" :value="t('admin.users.certificates_note')" />
                        <textarea
                            id="certificates_note"
                            v-model="form.certificates_note"
                            rows="3"
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-navy focus:ring-navy"
                        />
                        <InputError class="mt-2" :message="form.errors.certificates_note" />
                    </div>
                </div>

                <div class="flex items-center justify-between gap-3 pt-2">
                    <AppButton :href="route('admin.learners.index')" variant="outline" size="sm">
                        {{ t('admin.learners.cancel') }}
                    </AppButton>
                    <AppButton type="submit" :disabled="form.processing">
                        {{ isEditing ? t('admin.learners.save') : t('admin.learners.create_submit') }}
                    </AppButton>
                </div>
            </form>
        </div>
    </PortalLayout>
</template>
