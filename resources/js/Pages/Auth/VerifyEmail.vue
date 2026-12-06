<script setup>
import { computed } from 'vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { useLang } from '@/Composables/useLang';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
    status: {
        type: String,
    },
});

const { t } = useLang();

const form = useForm({});

const submit = () => {
    form.post(route('verification.send'));
};

const verificationLinkSent = computed(
    () => props.status === 'verification-link-sent',
);
</script>

<template>
    <GuestLayout>
        <Head :title="t('auth.verify.title')" />

        <div class="mb-4 text-sm text-vx-muted">
            {{ t('auth.verify.lead') }}
        </div>

        <div
            class="mb-4 text-sm font-medium text-teal-dark"
            v-if="verificationLinkSent"
        >
            {{ t('auth.verify.sent') }}
        </div>

        <form @submit.prevent="submit">
            <div class="mt-4 flex items-center justify-between gap-3">
                <PrimaryButton
                    :class="{ 'opacity-25': form.processing }"
                    :disabled="form.processing"
                >
                    {{ t('auth.verify.resend') }}
                </PrimaryButton>

                <Link
                    :href="route('logout')"
                    method="post"
                    as="button"
                    class="rounded-md text-sm text-vx-muted underline transition hover:text-vx-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-vx-accent focus-visible:ring-offset-2"
                >
                    {{ t('auth.verify.logout') }}
                </Link>
            </div>
        </form>
    </GuestLayout>
</template>
