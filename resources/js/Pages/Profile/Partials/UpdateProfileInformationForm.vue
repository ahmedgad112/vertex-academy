<script setup>
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import { useLang } from '@/Composables/useLang';
import { Link, useForm, usePage } from '@inertiajs/vue3';

defineProps({
    mustVerifyEmail: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});

const page = usePage();
const { t } = useLang();
const user = page.props.auth.user;

const form = useForm({
    name: user.name,
    email: user.email,
});
</script>

<template>
    <section class="rounded-xl border border-navy/10 bg-white p-6">
        <p class="text-xs font-semibold uppercase tracking-[0.14em] text-teal rtl:tracking-normal">
            {{ t('portal.profile.details_title') }}
        </p>
        <h3 class="mt-1 font-display text-xl font-semibold text-navy">{{ t('portal.profile.details_title') }}</h3>
        <p class="mt-1 text-sm text-navy-muted">{{ t('portal.profile.details_lead') }}</p>

        <form class="mt-6 grid gap-4 sm:grid-cols-2" @submit.prevent="form.patch(route('profile.update'))">
            <div>
                <InputLabel for="name" :value="t('auth.register.name')" />
                <input
                    id="name"
                    v-model="form.name"
                    type="text"
                    class="vx-input mt-1"
                    required
                    autofocus
                    autocomplete="name"
                />
                <InputError class="mt-2" :message="form.errors.name" />
            </div>

            <div>
                <InputLabel for="email" :value="t('auth.register.email')" />
                <input
                    id="email"
                    v-model="form.email"
                    type="email"
                    class="vx-input mt-1"
                    required
                    autocomplete="username"
                />
                <InputError class="mt-2" :message="form.errors.email" />
            </div>

            <div v-if="mustVerifyEmail && user.email_verified_at === null" class="sm:col-span-2">
                <p class="rounded-md border border-gold/30 bg-gold/10 px-3 py-2 text-sm text-navy">
                    {{ t('portal.profile.email_unverified') }}
                    <Link
                        :href="route('verification.send')"
                        method="post"
                        as="button"
                        class="ms-1 font-semibold text-teal underline hover:text-navy"
                    >
                        {{ t('portal.profile.resend_verification') }}
                    </Link>
                </p>

                <p
                    v-show="status === 'verification-link-sent'"
                    class="mt-2 text-sm font-medium text-teal-dark"
                >
                    {{ t('portal.profile.verification_sent') }}
                </p>
            </div>

            <div class="flex items-center gap-4 sm:col-span-2">
                <button
                    type="submit"
                    class="vx-btn vx-btn-sm vx-btn-solid"
                    :disabled="form.processing"
                >
                    {{ t('portal.profile.save') }}
                </button>
                <Transition
                    enter-active-class="transition ease-in-out"
                    enter-from-class="opacity-0"
                    leave-active-class="transition ease-in-out"
                    leave-to-class="opacity-0"
                >
                    <p v-if="form.recentlySuccessful" class="text-sm text-teal">
                        {{ t('portal.profile.saved') }}
                    </p>
                </Transition>
            </div>
        </form>
    </section>
</template>
