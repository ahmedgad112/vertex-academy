<script setup>
import FlashMessage from '@/Components/FlashMessage.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PasswordForm from '@/Components/PasswordForm.vue';
import TwoFactorSettings from '@/Components/TwoFactorSettings.vue';
import ProfilePhotoForm from '@/Components/ProfilePhotoForm.vue';
import PortalLayout from '@/Layouts/PortalLayout.vue';
import { useLang } from '@/Composables/useLang';
import { useInstructorLinks } from '@/Composables/usePortalLinks';
import { Head, useForm } from '@inertiajs/vue3';


const props = defineProps({
    details: { type: Object, default: null },
    instructor: Object,
    stats: Object,
});

const { t } = useLang();
const { links } = useInstructorLinks();

const form = useForm({
    name: props.instructor.name,
    email: props.instructor.email,
});

const submit = () => {
    form.patch(route('instructor.profile.update'), { preserveScroll: true });
};
</script>

<template>
    <Head :title="t('portal.profile')" />

    <PortalLayout portal="instructor" :title="t('portal.instructor')" :links="links">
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
                        <p class="truncate font-display text-xl font-semibold text-navy">{{ instructor.name }}</p>
                        <p dir="ltr" class="truncate text-sm text-navy-muted rtl:text-right">{{ instructor.email }}</p>
                    </div>

                    <div class="mt-5 border-t border-navy/10 pt-5">
                        <ProfilePhotoForm
                            :photo-url="instructor.photo_url"
                            :name="instructor.name"
                            :store-url="route('instructor.profile.photo.store')"
                            :destroy-url="route('instructor.profile.photo.destroy')"
                        />
                    </div>

                    <dl class="mt-6 space-y-3 border-t border-navy/10 pt-4 text-sm">
                        <div class="flex justify-between gap-3">
                            <dt class="text-navy-muted">{{ t('portal.profile.member_since') }}</dt>
                            <dd class="text-navy">{{ instructor.joined_at || '—' }}</dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-navy-muted">{{ t('instructor.dashboard.courses') }}</dt>
                            <dd class="text-navy">{{ stats.courses }}</dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-navy-muted">{{ t('instructor.dashboard.published') }}</dt>
                            <dd class="text-navy">{{ stats.published }}</dd>
                        </div>
                    </dl>

                    <dl v-if="details" class="mt-4 space-y-3 border-t border-navy/10 pt-4 text-sm">
                        <div v-for="[label, value] in [
                            ['auth.enrol.job_title', details.job_title],
                            ['auth.enrol.workplace', details.workplace],
                            ['auth.enrol.nationality', details.nationality],
                            ['auth.enrol.country', details.country],
                            ['auth.register.phone', details.phone],
                            ['auth.register.id_passport', details.id_passport],
                        ]" :key="label" class="flex justify-between gap-3">
                            <dt class="shrink-0 text-navy-muted">{{ t(label) }}</dt>
                            <dd class="min-w-0 break-words text-end text-navy">{{ value || '—' }}</dd>
                        </div>
                        <div class="flex flex-wrap gap-2 pt-1">
                            <a v-if="details.id_document_url" :href="details.id_document_url" target="_blank" rel="noopener" class="text-xs font-semibold text-teal hover:underline">{{ t('auth.enrol.id_document') }} ↗</a>
                            <a v-if="details.certificate_url" :href="details.certificate_url" target="_blank" rel="noopener" class="text-xs font-semibold text-teal hover:underline">{{ t('auth.enrol.certificate') }} ↗</a>
                        </div>
                    </dl>
                </aside>

                <div class="space-y-6">
                    <section class="rounded-xl border border-navy/10 bg-white p-6">
                        <p class="text-xs font-semibold uppercase tracking-[0.14em] text-teal rtl:tracking-normal">
                            {{ t('portal.profile.details_title') }}
                        </p>
                        <h3 class="mt-1 font-display text-xl font-semibold text-navy">{{ t('portal.profile.details_title') }}</h3>
                        <p class="mt-1 text-sm text-navy-muted">{{ t('portal.profile.details_lead') }}</p>

                        <form class="mt-6 grid gap-4 sm:grid-cols-2" @submit.prevent="submit">
                            <div>
                                <InputLabel for="name" :value="t('auth.register.name')" />
                                <input id="name" v-model="form.name" type="text" class="vx-input mt-1" required autocomplete="name" />
                                <InputError class="mt-2" :message="form.errors.name" />
                            </div>

                            <div>
                                <InputLabel for="email" :value="t('auth.register.email')" />
                                <input id="email" v-model="form.email" type="email" class="vx-input mt-1" required autocomplete="email" />
                                <InputError class="mt-2" :message="form.errors.email" />
                            </div>

                            <div class="flex items-center gap-4 sm:col-span-2">
                                <button
                                    type="submit"
                                    class="vx-btn vx-btn-sm vx-btn-solid"
                                    :disabled="form.processing"
                                >
                                    {{ t('portal.profile.save') }}
                                </button>
                                <span v-if="form.recentlySuccessful" class="text-sm text-teal">{{ t('portal.profile.saved') }}</span>
                            </div>
                        </form>
                    </section>

                    <PasswordForm />

                    <TwoFactorSettings />
                </div>
            </div>
        </div>
    </PortalLayout>
</template>
