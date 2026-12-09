<script setup>
import FlashMessage from '@/Components/FlashMessage.vue';
import PasswordForm from '@/Components/PasswordForm.vue';
import TwoFactorSettings from '@/Components/TwoFactorSettings.vue';
import ProfilePhotoForm from '@/Components/ProfilePhotoForm.vue';
import PortalLayout from '@/Layouts/PortalLayout.vue';
import DeleteUserForm from './Partials/DeleteUserForm.vue';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm.vue';
import { useAdminLinks } from '@/Composables/useAdminLinks';
import { useLang } from '@/Composables/useLang';
import { Head, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

defineProps({
    mustVerifyEmail: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});

const page = usePage();
const { links } = useAdminLinks();
const { t } = useLang();

const user = computed(() => page.props.auth.user);
</script>

<template>
    <Head :title="`${t('portal.profile')} · Admin`" />

    <PortalLayout portal="admin" :title="t('portal.admin')" :links="links">
        <template #header>
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-gold-muted rtl:tracking-normal">
                    {{ t('portal.section.account') }}
                </p>
                <h2 class="mt-1 font-display text-3xl font-semibold text-navy">{{ t('portal.profile') }}</h2>
                <p class="mt-1 text-sm text-navy-muted">{{ t('portal.profile.details_lead') }}</p>
            </div>
        </template>

        <div class="px-4 py-8 sm:px-6 lg:px-8">
            <FlashMessage />

            <div class="grid gap-6 xl:grid-cols-[300px_1fr]">
                <aside class="h-fit rounded-xl border border-navy/10 bg-white p-6">
                    <div class="min-w-0">
                        <p class="truncate font-display text-xl font-semibold text-navy">{{ user.name }}</p>
                        <p dir="ltr" class="truncate text-sm text-navy-muted rtl:text-right">{{ user.email }}</p>
                    </div>

                    <div class="mt-5 border-t border-navy/10 pt-5">
                        <ProfilePhotoForm
                            :photo-url="user.photo_url"
                            :name="user.name"
                            :store-url="route('profile.photo.store')"
                            :destroy-url="route('profile.photo.destroy')"
                        />
                    </div>

                    <dl class="mt-6 space-y-3 border-t border-navy/10 pt-4 text-sm">
                        <div class="flex justify-between gap-3">
                            <dt class="text-navy-muted">{{ t('applicants.role') }}</dt>
                            <dd class="text-navy">{{ user.role_label }}</dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-navy-muted">{{ t('applicants.account_status') }}</dt>
                            <dd>
                                <span
                                    class="rounded-md px-2 py-0.5 text-xs font-semibold"
                                    :class="user.is_active ? 'bg-teal-mist text-teal-dark' : 'bg-red-50 text-red-700'"
                                >
                                    {{ user.is_active ? t('applicants.active') : t('applicants.inactive') }}
                                </span>
                            </dd>
                        </div>
                    </dl>
                </aside>

                <div class="space-y-6">
                    <UpdateProfileInformationForm
                        :must-verify-email="mustVerifyEmail"
                        :status="status"
                    />

                    <PasswordForm />

                    <TwoFactorSettings />

                    <DeleteUserForm />
                </div>
            </div>
        </div>
    </PortalLayout>
</template>
