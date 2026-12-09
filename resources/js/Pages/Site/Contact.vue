<script setup>
import MarketingLayout from '@/Layouts/MarketingLayout.vue';
import { useLang } from '@/Composables/useLang';
import { photo } from '@/Composables/sitePhotos';
import InputError from '@/Components/InputError.vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    canLogin: Boolean,
    canRegister: Boolean,
    site: { type: Object, required: true },
});

const { t } = useLang();

const x = computed(() => props.site.texts);

const authUser = usePage().props.auth?.user;
const form = useForm({
    name: authUser?.name ?? '',
    email: authUser?.email ?? '',
    message: '',
    website: '',
});
const sent = ref(false);

const submit = () =>
    form.post(route('contact.store'), {
        preserveScroll: true,
        onSuccess: () => {
            sent.value = true;
            form.reset('message');
        },
    });
</script>

<template>
    <Head :title="t('nav.contact')" />

    <MarketingLayout :can-login="canLogin" :can-register="canRegister">
        <!-- Contact -->
        <section id="contact" class="vx-on-dark relative isolate overflow-hidden border-t border-vx-line/20 bg-vx-band py-24 sm:py-32">
            <img :src="photo('contact_banner')" alt="" loading="lazy" class="absolute inset-0 -z-20 h-full w-full object-cover" />
            <div class="absolute inset-0 -z-10 bg-vx-band/80" aria-hidden="true" />
            <div class="section-shell grid gap-10 lg:grid-cols-[1fr_1.05fr] lg:gap-14">
                <div>
                    <p class="eyebrow">{{ x['contact.eyebrow'] }}</p>
                    <h1 class="mt-4 display-title">{{ x['contact.title'] }}</h1>
                    <p class="mt-5 max-w-md body-copy">{{ x['contact.text'] }}</p>
                    <div class="mt-7 space-y-2 font-mono text-xs text-vx-muted" dir="ltr">
                        <p>{{ x['contact.email_1'] }}</p>
                        <p>{{ x['contact.email_2'] }}</p>
                    </div>
                    <Link v-if="canLogin" :href="route('login')" class="vx-btn vx-btn-primary mt-8">
                        {{ t('nav.sign_in') }}
                    </Link>
                </div>

                <form class="vx-card grid gap-4 p-6 sm:grid-cols-2 sm:p-8" @submit.prevent="submit">
                    <div v-if="sent" class="rounded-xl border border-teal/40 bg-teal-mist px-4 py-3 text-sm font-medium text-teal-dark sm:col-span-2" role="status">
                        {{ t('site.contact.sent') }}
                    </div>
                    <label class="hidden" aria-hidden="true">
                        Website
                        <input v-model="form.website" type="text" tabindex="-1" autocomplete="off" />
                    </label>
                    <label class="block">
                        <span class="vx-mono-label !text-vx-muted">{{ t('home.contact.name') }}</span>
                        <input v-model="form.name" type="text" class="vx-input mt-2" maxlength="120" required autocomplete="name" :placeholder="t('home.contact.name_ph')" />
                        <InputError class="mt-1.5" :message="form.errors.name" />
                    </label>
                    <label class="block">
                        <span class="vx-mono-label !text-vx-muted">{{ t('home.contact.email') }}</span>
                        <input v-model="form.email" type="email" class="vx-input mt-2" maxlength="255" required autocomplete="email" dir="ltr" :placeholder="t('home.contact.email_ph')" />
                        <InputError class="mt-1.5" :message="form.errors.email" />
                    </label>
                    <label class="block sm:col-span-2">
                        <span class="vx-mono-label !text-vx-muted">{{ t('home.contact.message') }}</span>
                        <textarea v-model="form.message" rows="4" class="vx-input mt-2" maxlength="5000" required dir="auto" :placeholder="t('home.contact.message_ph')" />
                        <InputError class="mt-1.5" :message="form.errors.message" />
                    </label>
                    <div class="sm:col-span-2">
                        <button type="submit" class="vx-btn vx-btn-primary" :disabled="form.processing">
                            {{ form.processing ? t('site.contact.sending') : t('home.contact.send') }}
                        </button>
                    </div>
                </form>
            </div>
        </section>
    </MarketingLayout>
</template>
