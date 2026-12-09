<script setup>
import AppButton from '@/Components/AppButton.vue';
import InputError from '@/Components/InputError.vue';
import PortalLayout from '@/Layouts/PortalLayout.vue';
import { useAdminLinks } from '@/Composables/useAdminLinks';
import { useLang } from '@/Composables/useLang';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

const props = defineProps({
    groupCounts: { type: Object, default: () => ({}) },
    history: { type: Array, default: () => [] },
    maxBody: { type: Number, default: 10000 },
});

const page = usePage();
const { t, locale } = useLang();
const { links } = useAdminLinks();

const AUDIENCES = ['selected', 'learners', 'instructors', 'admins', 'everyone'];

const form = useForm({
    audience: 'selected',
    user_ids: [],
    subject: '',
    body: '',
});

const picked = ref([]);
const search = ref('');
const results = ref([]);
const searching = ref(false);
let searchTimer = null;

const runSearch = async () => {
    searching.value = true;
    try {
        const { data } = await window.axios.get(route('admin.emails.recipients'), { params: { search: search.value } });
        results.value = data;
    } finally {
        searching.value = false;
    }
};

watch(search, () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(runSearch, 250);
});

const pick = (user) => {
    if (!picked.value.some((item) => item.id === user.id)) {
        picked.value.push(user);
    }
    search.value = '';
    results.value = [];
};

const unpick = (user) => {
    picked.value = picked.value.filter((item) => item.id !== user.id);
};

const availableResults = computed(() => results.value.filter((user) => !picked.value.some((item) => item.id === user.id)));

const recipientCount = computed(() => (form.audience === 'selected' ? picked.value.length : props.groupCounts[form.audience] || 0));

const send = () => {
    if (recipientCount.value === 0) {
        form.setError('audience', t('admin.emails.no_recipients'));

        return;
    }

    if (!confirm(t('admin.emails.confirm', { count: recipientCount.value }))) {
        return;
    }

    form.user_ids = picked.value.map((user) => user.id);
    form.post(route('admin.emails.store'), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            picked.value = [];
        },
    });
};

const openId = ref(null);

const formatDate = (value) =>
    value ? new Date(value).toLocaleString(locale.value === 'ar' ? 'ar-EG' : 'en-GB', { dateStyle: 'medium', timeStyle: 'short' }) : '';
</script>

<template>
    <Head :title="`${t('admin.emails.title')} · ${t('portal.admin')}`" />

    <PortalLayout portal="admin" :title="t('portal.admin')" :links="links">
        <template #header>
            <h2 class="font-display text-3xl font-semibold tracking-tight text-navy sm:text-4xl">{{ t('admin.emails.title') }}</h2>
            <p class="mt-2 max-w-2xl text-sm leading-relaxed text-navy-muted">{{ t('admin.emails.lead') }}</p>
        </template>

        <div class="max-w-4xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">
            <div v-if="page.props.flash?.success" class="rounded-xl border border-teal/30 bg-teal-mist px-4 py-3 text-sm text-teal-dark">
                {{ page.props.flash.success }}
            </div>

            <form class="vx-card space-y-5 p-4 sm:p-6" @submit.prevent="send">
                <div>
                    <p class="text-sm font-semibold text-navy">{{ t('admin.emails.to') }}</p>
                    <div class="mt-2 flex flex-wrap gap-2" role="radiogroup" :aria-label="t('admin.emails.to')">
                        <button
                            v-for="audience in AUDIENCES"
                            :key="audience"
                            type="button"
                            role="radio"
                            :aria-checked="form.audience === audience"
                            class="rounded-full border px-3.5 py-1.5 text-sm font-medium transition"
                            :class="form.audience === audience ? 'border-teal bg-teal text-white' : 'border-navy/15 text-navy hover:border-teal/60'"
                            @click="form.audience = audience; form.clearErrors('audience')"
                        >
                            {{ t(`admin.emails.audience.${audience}`) }}
                            <span v-if="audience !== 'selected'" class="ms-1 opacity-75">({{ groupCounts[audience] ?? 0 }})</span>
                        </button>
                    </div>
                    <InputError class="mt-1.5" :message="form.errors.audience || form.errors.user_ids" />
                </div>

                <div v-if="form.audience === 'selected'" class="space-y-3">
                    <div class="relative">
                        <input
                            v-model="search"
                            type="search"
                            class="vx-input"
                            :placeholder="t('admin.emails.search')"
                            autocomplete="off"
                            @focus="!results.length && runSearch()"
                        />
                        <ul v-if="availableResults.length" class="absolute inset-x-0 top-full z-20 mt-1 max-h-72 overflow-y-auto rounded-xl border border-navy/10 bg-white shadow-lg dark:bg-navy-deep">
                            <li v-for="user in availableResults" :key="user.id">
                                <button type="button" class="flex w-full items-center justify-between gap-3 px-4 py-2.5 text-start text-sm transition hover:bg-teal-mist" @click="pick(user)">
                                    <span class="min-w-0">
                                        <span class="block truncate font-medium text-navy">{{ user.name }}</span>
                                        <span class="block truncate text-xs text-navy-muted" dir="ltr">{{ user.email }}</span>
                                    </span>
                                    <span class="shrink-0 rounded-full bg-navy/[0.05] px-2 py-0.5 text-xs text-navy-muted">{{ t(`roles.${user.role}`) }}</span>
                                </button>
                            </li>
                        </ul>
                    </div>

                    <div v-if="picked.length" class="flex flex-wrap gap-2">
                        <span v-for="user in picked" :key="user.id" class="inline-flex items-center gap-1.5 rounded-full bg-teal-mist py-1 pe-1.5 ps-3 text-sm text-teal-dark">
                            {{ user.name }}
                            <button type="button" class="flex h-5 w-5 items-center justify-center rounded-full hover:bg-teal/20" :aria-label="t('admin.emails.remove', { name: user.name })" @click="unpick(user)">
                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                            </button>
                        </span>
                    </div>
                    <p v-else class="text-xs text-navy-muted">{{ t('admin.emails.pick_hint') }}</p>
                </div>

                <div>
                    <label for="subject" class="text-sm font-semibold text-navy">{{ t('admin.emails.subject') }}</label>
                    <input id="subject" v-model="form.subject" type="text" class="vx-input mt-1.5" maxlength="200" required />
                    <InputError class="mt-1.5" :message="form.errors.subject" />
                </div>

                <div>
                    <label for="body" class="text-sm font-semibold text-navy">{{ t('admin.emails.body') }}</label>
                    <textarea id="body" v-model="form.body" rows="9" class="vx-input mt-1.5" :maxlength="maxBody" required />
                    <div class="mt-1 flex flex-wrap justify-between gap-2 text-xs text-navy-muted">
                        <span>{{ t('admin.emails.body_hint') }}</span>
                        <span>{{ form.body.length }} / {{ maxBody }}</span>
                    </div>
                    <InputError class="mt-1.5" :message="form.errors.body" />
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-navy/8 pt-4">
                    <p class="text-sm text-navy-muted">{{ t('admin.emails.will_send', { count: recipientCount }) }}</p>
                    <AppButton type="submit" :disabled="form.processing">
                        {{ form.processing ? t('admin.emails.sending') : t('admin.emails.send') }}
                    </AppButton>
                </div>
            </form>

            <section class="space-y-3">
                <h3 class="font-display text-xl font-semibold text-navy">{{ t('admin.emails.history') }}</h3>
                <p v-if="!history.length" class="vx-card px-5 py-8 text-center text-sm text-navy-muted">{{ t('admin.emails.history_empty') }}</p>
                <ul v-else class="vx-card divide-y divide-navy/8 overflow-hidden">
                    <li v-for="email in history" :key="email.id">
                        <button type="button" class="flex w-full flex-wrap items-center gap-3 p-4 text-start transition hover:bg-navy/[0.02]" :aria-expanded="openId === email.id" @click="openId = openId === email.id ? null : email.id">
                            <div class="min-w-0 flex-1">
                                <p class="truncate font-semibold text-navy">{{ email.subject }}</p>
                                <p class="mt-0.5 text-xs text-navy-muted">
                                    {{ t(`admin.emails.audience.${email.audience}`) }} · {{ formatDate(email.sent_at) }}<span v-if="email.sender"> · {{ email.sender }}</span>
                                </p>
                            </div>
                            <span v-if="!email.finished" class="rounded-full bg-amber-500/10 px-2.5 py-1 text-xs font-semibold text-amber-700 dark:text-amber-300">{{ t('admin.emails.status_sending') }}</span>
                            <template v-else>
                                <span class="rounded-full bg-teal-mist px-2.5 py-1 text-xs font-semibold text-teal-dark">{{ t('admin.emails.sent_count', { sent: email.sent_count, total: email.recipient_count }) }}</span>
                                <span v-if="email.failed_count" class="rounded-full bg-rose-500/10 px-2.5 py-1 text-xs font-semibold text-rose-600 dark:text-rose-300">{{ t('admin.emails.failed_count', { count: email.failed_count }) }}</span>
                            </template>
                        </button>
                        <p v-if="openId === email.id" class="whitespace-pre-line border-t border-navy/8 bg-navy/[0.02] px-4 py-3 text-sm leading-relaxed text-navy">{{ email.body }}</p>
                    </li>
                </ul>
            </section>
        </div>
    </PortalLayout>
</template>
