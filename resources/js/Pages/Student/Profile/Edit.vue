<script setup>
import FlashMessage from '@/Components/FlashMessage.vue';
import DocumentUpload from '@/Components/DocumentUpload.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PasswordForm from '@/Components/PasswordForm.vue';
import TwoFactorSettings from '@/Components/TwoFactorSettings.vue';
import ProfilePhotoForm from '@/Components/ProfilePhotoForm.vue';
import PortalLayout from '@/Layouts/PortalLayout.vue';
import { useLang } from '@/Composables/useLang';
import { useStudentLinks } from '@/Composables/usePortalLinks';
import { Head, Link, useForm } from '@inertiajs/vue3';


const props = defineProps({
    student: Object,
    certificates: { type: Array, default: () => [] },
    stats: Object,
    countries: Array,
    jobTitles: { type: Array, default: () => [] },
    maxUploadKb: { type: Number, default: 5120 },
});

const { t } = useLang();
const { links } = useStudentLinks();

const form = useForm({
    name: props.student.name,
    email: props.student.email,
    phone: props.student.phone || '',
    affiliation: props.student.affiliation || '',
    country: props.student.country || '',
    certificates_note: props.student.certificates_note || '',
    nationality: props.student.nationality || '',
    job_title_id: props.student.job_title_id || '',
    id_document: null,
    certificate: null,
});

const submit = () => {
    form.transform((data) => ({ ...data, _method: 'patch' })).post(route('student.profile.update'), {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => form.reset('id_document', 'certificate'),
    });
};
</script>

<template>
    <Head :title="t('portal.profile')" />

    <PortalLayout portal="student" :title="t('portal.learner')" :links="links">
        <template #header>
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-gold-muted rtl:tracking-normal">
                    {{ t('portal.section.account') }}
                </p>
                <h2 class="mt-1 font-display text-2xl font-semibold text-navy sm:text-3xl">{{ t('portal.profile') }}</h2>
                <p class="mt-1 text-sm text-navy-muted">{{ t('portal.profile.details_lead') }}</p>
            </div>
        </template>

        <div class="px-3 py-6 sm:px-6 sm:py-8 lg:px-8">
            <FlashMessage />

            <div class="grid min-w-0 gap-6 xl:grid-cols-[300px_1fr]">
                <aside class="h-fit min-w-0 rounded-xl border border-navy/10 bg-white p-4 sm:p-6">
                    <div class="min-w-0">
                        <p class="break-words font-display text-xl font-semibold text-navy">{{ student.name }}</p>
                        <p dir="ltr" class="break-all text-sm text-navy-muted rtl:text-right">{{ student.email }}</p>
                    </div>

                    <div class="mt-5 border-t border-navy/10 pt-5">
                        <ProfilePhotoForm
                            :photo-url="student.photo_url"
                            :name="student.name"
                            :store-url="route('student.profile.photo.store')"
                            :destroy-url="route('student.profile.photo.destroy')"
                        />
                    </div>

                    <dl class="mt-6 space-y-3 border-t border-navy/10 pt-4 text-sm">
                        <div class="flex justify-between gap-3">
                            <dt class="text-navy-muted">{{ t('portal.profile.id_passport') }}</dt>
                            <dd class="font-mono text-navy">{{ student.id_passport || '—' }}</dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-navy-muted">{{ t('auth.enrol.job_title') }}</dt>
                            <dd class="text-end text-navy">{{ student.job_title || '—' }}</dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-navy-muted">{{ t('portal.profile.member_since') }}</dt>
                            <dd class="text-navy">{{ student.joined_at || '—' }}</dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-navy-muted">{{ t('portal.profile.courses_unlocked') }}</dt>
                            <dd class="text-navy">{{ stats.library }}</dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-navy-muted">{{ t('portal.profile.courses_completed') }}</dt>
                            <dd class="text-navy">{{ stats.completed }}</dd>
                        </div>
                    </dl>
                    <p class="mt-4 text-xs text-navy-muted">{{ t('portal.profile.id_locked') }}</p>
                </aside>

                <div class="space-y-6">
                    <section class="min-w-0 rounded-xl border border-navy/10 bg-white p-4 sm:p-6">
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

                            <div>
                                <InputLabel for="phone" :value="t('auth.register.phone')" />
                                <input id="phone" v-model="form.phone" type="text" class="vx-input mt-1" required autocomplete="tel" />
                                <InputError class="mt-2" :message="form.errors.phone" />
                            </div>

                            <div>
                                <InputLabel for="country" :value="t('auth.register.country')" />
                                <select id="country" v-model="form.country" class="vx-input mt-1" required>
                                    <option v-for="country in countries" :key="country.code" :value="country.name">
                                        {{ country.label }}
                                    </option>
                                </select>
                                <InputError class="mt-2" :message="form.errors.country" />
                            </div>

                            <div>
                                <InputLabel for="nationality" :value="t('auth.enrol.nationality')" />
                                <select id="nationality" v-model="form.nationality" class="vx-input mt-1" required>
                                    <option disabled value="">{{ t('auth.enrol.choose') }}</option>
                                    <option v-for="country in countries" :key="country.code" :value="country.name">
                                        {{ country.label }}
                                    </option>
                                </select>
                                <InputError class="mt-2" :message="form.errors.nationality" />
                            </div>

                            <div>
                                <InputLabel for="job_title_id" :value="t('auth.enrol.job_title')" />
                                <select id="job_title_id" v-model="form.job_title_id" class="vx-input mt-1" required>
                                    <option disabled value="">{{ t('auth.enrol.choose') }}</option>
                                    <option
                                        v-if="student.job_title_id && !jobTitles.some((title) => title.id === student.job_title_id)"
                                        :value="student.job_title_id"
                                    >
                                        {{ student.job_title }}
                                    </option>
                                    <option v-for="title in jobTitles" :key="title.id" :value="title.id">{{ title.label }}</option>
                                </select>
                                <InputError class="mt-2" :message="form.errors.job_title_id" />
                            </div>

                            <div class="sm:col-span-2">
                                <InputLabel for="affiliation" :value="t('auth.enrol.workplace')" />
                                <input id="affiliation" v-model="form.affiliation" type="text" class="vx-input mt-1" required />
                                <InputError class="mt-2" :message="form.errors.affiliation" />
                            </div>

                            <div class="sm:col-span-2">
                                <InputLabel for="certificates_note" :value="t('auth.register.certificates')" />
                                <textarea id="certificates_note" v-model="form.certificates_note" rows="4" class="vx-input mt-1" />
                                <InputError class="mt-2" :message="form.errors.certificates_note" />
                            </div>

                            <div class="space-y-4 border-t border-navy/10 pt-5 sm:col-span-2">
                                <p class="text-sm font-semibold text-navy">{{ t('auth.enrol.section_documents') }}</p>
                                <div v-for="doc in [
                                    { key: 'id_document', label: t('auth.enrol.id_document'), url: student.id_document_url },
                                    { key: 'certificate', label: t('auth.enrol.certificate'), url: student.certificate_url },
                                ]" :key="doc.key">
                                    <DocumentUpload
                                        :id="doc.key"
                                        v-model="form[doc.key]"
                                        :label="doc.label"
                                        :required="!doc.url"
                                        :max-kb="maxUploadKb"
                                        :hint="doc.url ? t('portal.profile.document_replace_hint') : ''"
                                        :error="form.errors[doc.key]"
                                    />
                                    <a v-if="doc.url" :href="doc.url" target="_blank" rel="noopener" class="mt-1.5 inline-flex text-xs font-semibold text-teal hover:underline">
                                        {{ t('portal.profile.document_view') }} ↗
                                    </a>
                                    <p v-else class="mt-1.5 text-xs font-semibold text-rose-600">{{ t('portal.profile.document_missing') }}</p>
                                </div>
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

                    <section class="rounded-xl border border-navy/10 bg-white p-6">
                        <p class="text-xs font-semibold uppercase tracking-[0.14em] text-teal rtl:tracking-normal">
                            {{ t('portal.profile.certificates_eyebrow') }}
                        </p>
                        <h3 class="mt-1 font-display text-xl font-semibold text-navy">
                            {{ t('portal.profile.certificates_title') }}
                        </h3>
                        <p class="mt-1 text-sm text-navy-muted">{{ t('portal.profile.certificates_lead') }}</p>

                        <p v-if="!certificates.length" class="mt-6 text-sm text-navy-muted">
                            {{ t('portal.profile.certificates_empty') }}
                        </p>

                        <ul v-else class="mt-6 divide-y divide-navy/10 border border-navy/10">
                            <li
                                v-for="certificate in certificates"
                                :key="certificate.id"
                                class="flex flex-wrap items-center justify-between gap-3 px-4 py-4"
                            >
                                <div class="min-w-0">
                                    <p class="font-semibold text-navy">{{ certificate.course }}</p>
                                    <p class="mt-1 text-xs text-navy-muted">
                                        {{ t('public.certificates.serial') }}:
                                        <span class="font-mono text-navy">{{ certificate.serial }}</span>
                                    </p>
                                    <p v-if="certificate.issued_at" class="text-xs text-navy-muted">
                                        {{ t('public.certificates.issued') }}: {{ certificate.issued_at }}
                                    </p>
                                </div>
                                <div class="flex flex-wrap gap-2">
                                    <Link :href="certificate.view_url" class="vx-btn vx-btn-sm vx-btn-outline">
                                        {{ t('portal.profile.certificates_view') }}
                                    </Link>
                                    <Link :href="certificate.pdf_url" class="vx-btn vx-btn-sm vx-btn-solid">
                                        {{ t('portal.profile.certificates_pdf') }}
                                    </Link>
                                </div>
                            </li>
                        </ul>
                    </section>

                    <PasswordForm />

                    <TwoFactorSettings />
                </div>
            </div>
        </div>
    </PortalLayout>
</template>
