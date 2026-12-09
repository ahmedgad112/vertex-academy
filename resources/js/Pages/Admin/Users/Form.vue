<script setup>
import AppButton from '@/Components/AppButton.vue';
import PortalLayout from '@/Layouts/PortalLayout.vue';
import { useAdminLinks } from '@/Composables/useAdminLinks';
import { useLang } from '@/Composables/useLang';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PasswordInput from '@/Components/PasswordInput.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    user: Object,
    roles: Array,
    permissionMatrix: Object,
});

const isEditing = computed(() => !!props.user);

const form = useForm({
    name: props.user?.name || '',
    email: props.user?.email || '',
    password: '',
    password_confirmation: '',
    role: props.user?.role || props.roles?.[0]?.value || 'instructor',
    is_active: props.user?.is_active ?? true,
    id_passport: props.user?.id_passport || '',
    phone: props.user?.phone || '',
    affiliation: props.user?.affiliation || '',
    country: props.user?.country || '',
    certificates_note: props.user?.certificates_note || '',
});

const { links } = useAdminLinks();
const { t } = useLang();

const selectedPermissions = computed(
    () => props.permissionMatrix[form.role] || [],
);

const submit = () => {
    if (isEditing.value) {
        form.put(route('admin.users.update', props.user.id));
        return;
    }

    form.post(route('admin.users.store'));
};
</script>

<template>
    <Head :title="isEditing ? t('admin.users.edit_head') : t('admin.users.create_head')" />

    <PortalLayout portal="admin" :title="t('portal.admin')" :links="links">
        <template #header>
            <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div class="min-w-0">
                    <AppButton :href="route('admin.users.index')" variant="outline" size="sm">
                        ← {{ t('admin.users.title') }}
                    </AppButton>
                    <div class="mt-3">
                        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-gold-muted rtl:tracking-normal">
                            {{ t('portal.section.users') }}
                        </p>
                        <h2 class="mt-1 font-display text-3xl font-semibold tracking-tight text-navy sm:text-4xl">
                            {{ isEditing ? t('admin.users.edit_title') : t('admin.users.create_title') }}
                        </h2>
                    </div>
                </div>
            </div>
        </template>

        <div class="px-4 py-8 sm:px-6 lg:px-8">
            <form class="grid gap-6 lg:grid-cols-[1.2fr_0.8fr]" @submit.prevent="submit">
                <div class="vx-card space-y-5 p-6 sm:p-8">
                    <section class="space-y-4">
                        <p class="text-xs font-semibold uppercase tracking-[0.16em] text-navy-muted">
                            {{ t('admin.users.section.account') }}
                        </p>

                        <div>
                            <InputLabel for="name" :value="t('admin.users.full_name')" />
                            <TextInput id="name" v-model="form.name" class="mt-1 block w-full" required />
                            <InputError class="mt-2" :message="form.errors.name" />
                        </div>

                        <div>
                            <InputLabel for="email" :value="t('admin.learners.col.email')" />
                            <TextInput id="email" v-model="form.email" type="email" class="mt-1 block w-full" required />
                            <InputError class="mt-2" :message="form.errors.email" />
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <InputLabel for="role" :value="t('applicants.role')" />
                                <select
                                    id="role"
                                    v-model="form.role"
                                    class="mt-1 block w-full rounded-xl border-navy/10 shadow-sm focus:border-teal/40 focus:ring-2 focus:ring-teal/20"
                                >
                                    <option v-for="role in roles" :key="role.value" :value="role.value">
                                        {{ role.label }}
                                    </option>
                                </select>
                                <InputError class="mt-2" :message="form.errors.role" />
                            </div>

                            <div>
                                <InputLabel for="is_active" :value="t('admin.users.col.status')" />
                                <select
                                    id="is_active"
                                    v-model="form.is_active"
                                    class="mt-1 block w-full rounded-xl border-navy/10 shadow-sm focus:border-teal/40 focus:ring-2 focus:ring-teal/20"
                                >
                                    <option :value="true">{{ t('applicants.active') }}</option>
                                    <option :value="false">{{ t('applicants.inactive') }}</option>
                                </select>
                                <InputError class="mt-2" :message="form.errors.is_active" />
                            </div>
                        </div>
                    </section>

                    <section class="space-y-4 border-t border-navy/8 pt-5">
                        <p class="text-xs font-semibold uppercase tracking-[0.16em] text-navy-muted">
                            {{ t('admin.users.section.password') }}
                        </p>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <InputLabel for="password" :value="isEditing ? t('admin.users.new_password_optional') : t('admin.users.password')" />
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
                    </section>

                    <section v-if="form.role === 'learner'" class="space-y-4 border-t border-navy/8 pt-5">
                        <p class="text-xs font-semibold uppercase tracking-[0.16em] text-teal">
                            {{ t('admin.users.section.learner_profile') }}
                        </p>

                        <div>
                            <InputLabel for="id_passport" :value="t('applicants.id_passport')" />
                            <TextInput id="id_passport" v-model="form.id_passport" class="mt-1 block w-full" />
                            <InputError class="mt-2" :message="form.errors.id_passport" />
                        </div>
                        <div>
                            <InputLabel for="affiliation" :value="t('applicants.affiliation')" />
                            <TextInput id="affiliation" v-model="form.affiliation" class="mt-1 block w-full" />
                            <InputError class="mt-2" :message="form.errors.affiliation" />
                        </div>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <InputLabel for="phone" :value="t('applicants.phone')" />
                                <TextInput id="phone" v-model="form.phone" class="mt-1 block w-full" />
                            </div>
                            <div>
                                <InputLabel for="country" :value="t('applicants.country')" />
                                <TextInput id="country" v-model="form.country" class="mt-1 block w-full" />
                            </div>
                        </div>
                        <div>
                            <InputLabel for="certificates_note" :value="t('admin.users.certificates_note')" />
                            <textarea
                                id="certificates_note"
                                v-model="form.certificates_note"
                                rows="3"
                                class="mt-1 block w-full rounded-xl border-navy/10 shadow-sm focus:border-teal/40 focus:ring-2 focus:ring-teal/20"
                            />
                        </div>
                    </section>

                    <div class="flex items-center justify-between gap-3 border-t border-navy/8 pt-5">
                        <AppButton :href="route('admin.users.index')" variant="outline" size="sm">
                            {{ t('admin.learners.cancel') }}
                        </AppButton>
                        <AppButton type="submit" :disabled="form.processing">
                            {{ isEditing ? t('admin.users.save_changes') : t('admin.users.create_user') }}
                        </AppButton>
                    </div>
                </div>

                <aside class="vx-card overflow-hidden">
                    <div class="border-b border-navy/8 bg-gradient-to-br from-navy to-navy/90 px-6 py-5">
                        <p class="text-xs font-semibold uppercase tracking-[0.18em] text-gold-soft">
                            {{ t('admin.users.permissions_for') }} {{ form.role }}
                        </p>
                    </div>
                    <ul class="space-y-1 p-5">
                        <li
                            v-for="permission in selectedPermissions"
                            :key="permission.value"
                            class="flex items-start gap-2 rounded-lg px-2 py-1.5 text-sm text-navy-muted transition hover:bg-navy/[0.04] hover:text-navy"
                        >
                            <span class="mt-0.5 text-teal" aria-hidden="true">✓</span>
                            {{ permission.label }}
                        </li>
                        <li v-if="!selectedPermissions.length" class="px-2 py-1.5 text-sm text-navy-muted">
                            {{ t('admin.users.no_permissions') }}
                        </li>
                    </ul>
                </aside>
            </form>
        </div>
    </PortalLayout>
</template>
