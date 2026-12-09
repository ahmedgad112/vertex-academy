<script setup>
import DocumentUpload from '@/Components/DocumentUpload.vue';
import EmailCodeVerifier from '@/Components/EmailCodeVerifier.vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import PasswordInput from '@/Components/PasswordInput.vue';
import PhotoPicker from '@/Components/PhotoPicker.vue';
import { useLang } from '@/Composables/useLang';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

const props = defineProps({
    countries: { type: Array, default: () => [] },
    jobTitles: { type: Array, default: () => [] },
    initialRole: { type: String, default: 'learner' },
    maxUploadKb: { type: Number, default: 5120 },
    maxPhotoKb: { type: Number, default: 20480 },
    prefillEmail: { type: String, default: null },
    verifiedEmail: { type: String, default: null },
    codeLength: { type: Number, default: 6 },
    status: { type: String, default: null },
});

const { t } = useLang();

const ROLES = [
    { key: 'learner', icon: 'M4.26 10.15A50.6 50.6 0 001.64 9.4c3-2.2 6.43-3.8 10.36-4.65 3.93.85 7.36 2.45 10.36 4.65-.89.26-1.76.5-2.62.75M4.26 10.15a50.7 50.7 0 0115.48 0M4.26 10.15v6.1M19.74 10.15v6.1M12 21v-5.6' },
    { key: 'instructor', icon: 'M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.5 20.12a7.5 7.5 0 0115 0A17.9 17.9 0 0112 21.75c-2.68 0-5.22-.58-7.5-1.63z' },
];

const form = useForm({
    role: props.initialRole,
    name: '',
    email: props.prefillEmail || '',
    id_passport: '',
    id_document: null,
    nationality: '',
    country: 'Egypt',
    phone: '+20',
    job_title_id: '',
    workplace: '',
    certificate: null,
    photo: null,
    password: '',
    password_confirmation: '',
});

const isInstructor = computed(() => form.role === 'instructor');

const emailVerified = ref(!!props.verifiedEmail && props.verifiedEmail === form.email);
const emailNeedsCode = ref(false);

const sortedCountries = computed(() => [...props.countries].sort((a, b) => (a.code === 'OTHER' ? 1 : b.code === 'OTHER' ? -1 : a.label.localeCompare(b.label))));

const dialCode = computed(() => props.countries.find((country) => country.name === form.country)?.dial_code || '');

watch(
    () => form.country,
    () => {
        if (!dialCode.value || dialCode.value === '+') {
            return;
        }
        const localNumber = form.phone.replace(/^\+\d+\s*/, '').trim();
        form.phone = `${dialCode.value}${localNumber}`;
    },
);

const submit = () => {
    if (!emailVerified.value) {
        emailNeedsCode.value = true;
        document.getElementById('email')?.scrollIntoView({ behavior: 'smooth', block: 'center' });

        return;
    }

    emailNeedsCode.value = false;
    form.post(route('register'), {
        forceFormData: true,
        preserveScroll: true,
        onFinish: () => form.reset('password', 'password_confirmation'),
        onError: () => document.querySelector('[data-enrol-error]')?.scrollIntoView({ behavior: 'smooth', block: 'center' }),
    });
};

const fieldLabel = 'block text-sm font-medium text-vx-ink';
</script>

<template>
    <GuestLayout wide>
        <Head :title="t('auth.register.title')" />

        <div class="space-y-2">
            <p class="eyebrow">{{ t('auth.register.eyebrow') }}</p>
            <h1 class="font-display text-3xl font-semibold leading-tight text-vx-ink sm:text-4xl">{{ t('auth.enrol.heading') }}</h1>
            <p class="max-w-xl text-sm leading-relaxed text-vx-muted sm:text-base">{{ t('auth.enrol.lead') }}</p>
        </div>

        <div v-if="status" class="mt-5 rounded-lg border border-vx-accent/25 bg-vx-accent/10 px-3.5 py-2.5 text-sm font-medium text-vx-accent">
            {{ status }}
        </div>

        <!-- Learner / instructor -->
        <div class="mt-6 grid grid-cols-2 gap-3" role="radiogroup" :aria-label="t('auth.enrol.as')">
            <button
                v-for="role in ROLES"
                :key="role.key"
                type="button"
                role="radio"
                :aria-checked="form.role === role.key"
                class="flex items-start gap-3 rounded-2xl border p-3 text-start transition sm:p-4"
                :class="form.role === role.key ? 'border-vx-accent bg-vx-accent/10 shadow-md' : 'border-vx-line/30 bg-vx-surface/50 hover:border-vx-accent/50'"
                @click="form.role = role.key"
            >
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl transition" :class="form.role === role.key ? 'bg-vx-primary text-vx-primary-ink' : 'bg-vx-elevated text-vx-muted'">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" :d="role.icon" /></svg>
                </span>
                <span class="min-w-0">
                    <span class="block font-display text-lg font-semibold leading-tight text-vx-ink">{{ t(`auth.enrol.as_${role.key}`) }}</span>
                    <span class="mt-0.5 hidden text-xs leading-relaxed text-vx-muted sm:block">{{ t(`auth.enrol.as_${role.key}_desc`) }}</span>
                </span>
            </button>
        </div>
        <InputError class="mt-2" :message="form.errors.role" />

        <div v-if="isInstructor" class="mt-4 flex gap-3 rounded-xl border border-vx-accent/30 bg-vx-accent/10 px-4 py-3 text-sm text-vx-ink">
            <svg class="mt-0.5 h-5 w-5 shrink-0 text-vx-accent" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.04-.02a.75.75 0 011.06.85l-.7 2.84a.75.75 0 001.06.85l.04-.02M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.01" /></svg>
            {{ t('auth.enrol.instructor_note') }}
        </div>

        <div v-if="Object.keys(form.errors).length" data-enrol-error class="mt-4 rounded-xl border border-rose-500/40 bg-rose-500/10 px-4 py-3 text-sm text-rose-600 dark:text-rose-300">
            {{ t('auth.enrol.fix_errors') }}
        </div>

        <form class="mt-6 space-y-8" novalidate @submit.prevent="submit">
            <!-- 1. Personal details -->
            <fieldset class="space-y-4">
                <legend class="mb-3 flex items-center gap-2 font-display text-lg font-semibold text-vx-ink">
                    <span class="flex h-7 w-7 items-center justify-center rounded-full bg-vx-accent text-xs font-bold text-white">1</span>
                    {{ t('auth.enrol.section_personal') }}
                </legend>

                <PhotoPicker v-model="form.photo" :label="t('auth.enrol.photo')" :hint="t('auth.enrol.photo_hint')" :max-kb="maxPhotoKb" :error="form.errors.photo" />

                <div>
                    <label for="name" :class="fieldLabel">{{ t('auth.enrol.full_name') }} <span class="text-vx-accent">*</span></label>
                    <input id="name" v-model="form.name" type="text" class="vx-input mt-1.5" required autocomplete="name" />
                    <InputError class="mt-1.5" :message="form.errors.name" />
                </div>

                <EmailCodeVerifier
                    v-model="form.email"
                    v-model:verified="emailVerified"
                    :label="t('auth.register.email')"
                    :code-length="codeLength"
                    :error="form.errors.email || (emailNeedsCode ? t('auth.enrol.code.required') : null)"
                />

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="id_passport" :class="fieldLabel">{{ t('auth.register.id_passport') }} <span class="text-vx-accent">*</span></label>
                        <input id="id_passport" v-model="form.id_passport" type="text" dir="ltr" class="vx-input mt-1.5" required />
                        <InputError class="mt-1.5" :message="form.errors.id_passport" />
                    </div>
                    <div>
                        <label for="phone" :class="fieldLabel">{{ t('auth.register.phone') }} <span class="text-vx-accent">*</span></label>
                        <input id="phone" v-model="form.phone" type="tel" dir="ltr" class="vx-input mt-1.5" required autocomplete="tel" :placeholder="`${dialCode}1XXXXXXXXX`" />
                        <InputError class="mt-1.5" :message="form.errors.phone" />
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="nationality" :class="fieldLabel">{{ t('auth.enrol.nationality') }} <span class="text-vx-accent">*</span></label>
                        <select id="nationality" v-model="form.nationality" class="vx-input mt-1.5" required>
                            <option disabled value="">{{ t('auth.enrol.choose') }}</option>
                            <option v-for="country in sortedCountries" :key="country.code" :value="country.name">{{ country.label }}</option>
                        </select>
                        <InputError class="mt-1.5" :message="form.errors.nationality" />
                    </div>
                    <div>
                        <label for="country" :class="fieldLabel">{{ t('auth.enrol.country') }} <span class="text-vx-accent">*</span></label>
                        <select id="country" v-model="form.country" class="vx-input mt-1.5" required>
                            <option disabled value="">{{ t('auth.enrol.choose') }}</option>
                            <option v-for="country in sortedCountries" :key="country.code" :value="country.name">{{ country.label }}</option>
                        </select>
                        <InputError class="mt-1.5" :message="form.errors.country" />
                    </div>
                </div>
            </fieldset>

            <!-- 2. Work -->
            <fieldset class="space-y-4">
                <legend class="mb-3 flex items-center gap-2 font-display text-lg font-semibold text-vx-ink">
                    <span class="flex h-7 w-7 items-center justify-center rounded-full bg-vx-accent text-xs font-bold text-white">2</span>
                    {{ t('auth.enrol.section_work') }}
                </legend>

                <div>
                    <label for="job_title_id" :class="fieldLabel">{{ t('auth.enrol.job_title') }} <span class="text-vx-accent">*</span></label>
                    <select id="job_title_id" v-model="form.job_title_id" class="vx-input mt-1.5" required>
                        <option disabled value="">{{ t('auth.enrol.choose') }}</option>
                        <option v-for="title in jobTitles" :key="title.id" :value="title.id">{{ title.label }}</option>
                    </select>
                    <InputError class="mt-1.5" :message="form.errors.job_title_id" />
                </div>

                <Transition enter-from-class="opacity-0 -translate-y-1" enter-active-class="transition duration-300">
                    <div v-if="form.job_title_id">
                        <label for="workplace" :class="fieldLabel">{{ t('auth.enrol.workplace') }} <span class="text-vx-accent">*</span></label>
                        <input id="workplace" v-model="form.workplace" type="text" class="vx-input mt-1.5" required :placeholder="t('auth.enrol.workplace_ph')" />
                        <InputError class="mt-1.5" :message="form.errors.workplace" />
                    </div>
                </Transition>
                <InputError v-if="!form.job_title_id" :message="form.errors.workplace" />
            </fieldset>

            <!-- 3. Documents -->
            <fieldset class="space-y-4">
                <legend class="mb-3 flex items-center gap-2 font-display text-lg font-semibold text-vx-ink">
                    <span class="flex h-7 w-7 items-center justify-center rounded-full bg-vx-accent text-xs font-bold text-white">3</span>
                    {{ t('auth.enrol.section_documents') }}
                </legend>
                <DocumentUpload id="id_document" v-model="form.id_document" :label="t('auth.enrol.id_document')" :max-kb="maxUploadKb" :error="form.errors.id_document" />
                <DocumentUpload id="certificate" v-model="form.certificate" :label="t('auth.enrol.certificate')" :hint="t('auth.enrol.certificate_hint')" :max-kb="maxUploadKb" :error="form.errors.certificate" />
            </fieldset>

            <!-- 4. Password -->
            <fieldset class="space-y-4">
                <legend class="mb-3 flex items-center gap-2 font-display text-lg font-semibold text-vx-ink">
                    <span class="flex h-7 w-7 items-center justify-center rounded-full bg-vx-accent text-xs font-bold text-white">4</span>
                    {{ t('auth.enrol.section_password') }}
                </legend>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="password" :class="fieldLabel">{{ t('auth.register.password') }} <span class="text-vx-accent">*</span></label>
                        <PasswordInput id="password" v-model="form.password" class="vx-input mt-1.5 block" required autocomplete="new-password" />
                        <InputError class="mt-1.5" :message="form.errors.password" />
                    </div>
                    <div>
                        <label for="password_confirmation" :class="fieldLabel">{{ t('auth.register.password_confirm') }} <span class="text-vx-accent">*</span></label>
                        <PasswordInput id="password_confirmation" v-model="form.password_confirmation" class="vx-input mt-1.5 block" required autocomplete="new-password" />
                    </div>
                </div>
            </fieldset>

            <div class="space-y-4">
                <button type="submit" class="vx-btn vx-btn-primary w-full" :class="{ 'opacity-50': form.processing }" :disabled="form.processing">
                    <span v-if="form.processing && form.progress">{{ t('auth.enrol.uploading', { percent: form.progress.percentage }) }}</span>
                    <span v-else>{{ isInstructor ? t('auth.enrol.submit_instructor') : t('auth.enrol.submit_learner') }}</span>
                </button>
                <p class="text-center text-sm text-vx-muted">
                    {{ t('auth.register.already') }}
                    <Link :href="route(isInstructor ? 'instructor.login' : 'student.login')" class="ms-1 font-semibold text-vx-accent transition hover:text-vx-accent-hover">
                        {{ t('nav.sign_in') }}
                    </Link>
                </p>
            </div>
        </form>
    </GuestLayout>
</template>
