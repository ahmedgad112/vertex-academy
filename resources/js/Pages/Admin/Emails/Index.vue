<script setup>
import AppButton from '@/Components/AppButton.vue';
import InputError from '@/Components/InputError.vue';
import PortalLayout from '@/Layouts/PortalLayout.vue';
import { useAdminLinks } from '@/Composables/useAdminLinks';
import { useLang } from '@/Composables/useLang';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { computed, onMounted, reactive, ref, watch } from 'vue';

const props = defineProps({
    groupCounts: { type: Object, default: () => ({}) },
    history: { type: Array, default: () => [] },
    maxBody: { type: Number, default: 10000 },
    courses: { type: Array, default: () => [] },
});

const page = usePage();
const { t, locale } = useLang();
const { links } = useAdminLinks();

const ROLE_FILTERS = ['', 'learner', 'instructor', 'admin'];

const form = useForm({
    audience: 'selected',
    user_ids: [],
    subject: '',
    body: '',
});

const filters = reactive({ search: '', role: '', course_id: '' });
const listed = ref([]);
const listedTotal = ref(0);
const loading = ref(false);
const selected = ref(new Map());
const showAllSelected = ref(false);
let searchTimer = null;
let requestId = 0;

const loadUsers = async () => {
    const current = ++requestId;
    loading.value = true;
    try {
        const { data } = await window.axios.get(route('admin.emails.recipients'), {
            params: { search: filters.search || undefined, role: filters.role || undefined, course_id: filters.course_id || undefined },
        });
        if (current === requestId) {
            listed.value = data.users;
            listedTotal.value = data.total;
        }
    } finally {
        if (current === requestId) {
            loading.value = false;
        }
    }
};

onMounted(loadUsers);
watch(() => [filters.role, filters.course_id], loadUsers);
watch(
    () => filters.search,
    () => {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(loadUsers, 250);
    },
);

const roleCount = (role) => (role === '' ? props.groupCounts.everyone : props.groupCounts[`${role}s`]) ?? 0;

const isSelected = (user) => selected.value.has(user.id);

const toggle = (user) => {
    const next = new Map(selected.value);
    next.has(user.id) ? next.delete(user.id) : next.set(user.id, user);
    selected.value = next;
    form.clearErrors('audience', 'user_ids');
};

const allListedSelected = computed(() => listed.value.length > 0 && listed.value.every((user) => selected.value.has(user.id)));

const toggleAllListed = () => {
    const next = new Map(selected.value);
    if (allListedSelected.value) {
        listed.value.forEach((user) => next.delete(user.id));
    } else {
        listed.value.forEach((user) => next.set(user.id, user));
    }
    selected.value = next;
    form.clearErrors('audience', 'user_ids');
};

const clearSelection = () => {
    selected.value = new Map();
    showAllSelected.value = false;
};

const resetFilters = () => {
    filters.search = '';
    filters.role = '';
    filters.course_id = '';
};

const hasFilters = computed(() => filters.search !== '' || filters.role !== '' || filters.course_id !== '');

const selectedUsers = computed(() => [...selected.value.values()]);
const visibleSelected = computed(() => (showAllSelected.value ? selectedUsers.value : selectedUsers.value.slice(0, 12)));

const recipientCount = computed(() => selected.value.size);

const send = () => {
    if (recipientCount.value === 0) {
        form.setError('audience', t('admin.emails.no_recipients'));

        return;
    }

    if (!confirm(t('admin.emails.confirm', { count: recipientCount.value }))) {
        return;
    }

    form.user_ids = [...selected.value.keys()];
    form.post(route('admin.emails.store'), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            clearSelection();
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
                <div class="space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="text-sm font-semibold text-navy">{{ t('admin.emails.to') }}</p>
                        <button v-if="hasFilters" type="button" class="text-xs font-semibold text-teal hover:underline" @click="resetFilters">{{ t('admin.emails.reset_filters') }}</button>
                    </div>

                    <div class="flex flex-wrap gap-2" role="radiogroup" :aria-label="t('admin.emails.filter_role')">
                        <button
                            v-for="role in ROLE_FILTERS"
                            :key="role || 'all'"
                            type="button"
                            role="radio"
                            :aria-checked="filters.role === role"
                            class="rounded-full border px-3.5 py-1.5 text-sm font-medium transition"
                            :class="filters.role === role ? 'border-teal bg-teal text-white' : 'border-navy/15 text-navy hover:border-teal/60'"
                            @click="filters.role = role"
                        >
                            {{ t(`admin.emails.role_filter.${role || 'all'}`) }}
                            <span class="ms-1 opacity-75">({{ roleCount(role) }})</span>
                        </button>
                    </div>

                    <div class="grid gap-2 sm:grid-cols-[1fr_minmax(0,16rem)]">
                        <input v-model="filters.search" type="search" class="vx-input" :placeholder="t('admin.emails.search')" autocomplete="off" />
                        <select v-model="filters.course_id" class="vx-input" :aria-label="t('admin.emails.filter_course')">
                            <option value="">{{ t('admin.emails.any_course') }}</option>
                            <option v-for="course in courses" :key="course.id" :value="course.id">{{ course.title }}</option>
                        </select>
                    </div>

                    <div class="overflow-hidden rounded-xl border border-navy/10">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-navy/10 bg-navy/[0.03] px-3 py-2">
                            <label class="flex cursor-pointer items-center gap-2 text-sm font-medium text-navy">
                                <input type="checkbox" class="h-4 w-4 rounded border-navy/30 text-teal focus:ring-teal" :checked="allListedSelected" :disabled="!listed.length" @change="toggleAllListed" />
                                {{ t('admin.emails.select_all_shown', { count: listed.length }) }}
                            </label>
                            <span class="text-xs text-navy-muted">
                                {{ loading ? t('admin.emails.loading') : t('admin.emails.matching', { count: listedTotal }) }}
                            </span>
                        </div>
                        <ul class="max-h-80 divide-y divide-navy/8 overflow-y-auto" :class="{ 'opacity-60': loading }">
                            <li v-if="!listed.length && !loading" class="px-4 py-6 text-center text-sm text-navy-muted">{{ t('admin.emails.no_matches') }}</li>
                            <li v-for="user in listed" :key="user.id">
                                <label class="flex cursor-pointer items-center gap-3 px-3 py-2.5 transition hover:bg-teal-mist/60" :class="{ 'bg-teal-mist/40': isSelected(user) }">
                                    <input type="checkbox" class="h-4 w-4 shrink-0 rounded border-navy/30 text-teal focus:ring-teal" :checked="isSelected(user)" @change="toggle(user)" />
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate text-sm font-medium text-navy">{{ user.name }}</span>
                                        <span class="block truncate text-xs text-navy-muted" dir="ltr">{{ user.email }}</span>
                                    </span>
                                    <span class="shrink-0 rounded-full bg-navy/[0.05] px-2 py-0.5 text-xs text-navy-muted">{{ t(`roles.${user.role}`) }}</span>
                                </label>
                            </li>
                        </ul>
                    </div>

                    <div v-if="selected.size" class="rounded-xl bg-teal-mist/50 p-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="text-sm font-semibold text-teal-dark">{{ t('admin.emails.selected', { count: selected.size }) }}</p>
                            <button type="button" class="text-xs font-semibold text-rose-600 hover:underline dark:text-rose-300" @click="clearSelection">{{ t('admin.emails.clear_selection') }}</button>
                        </div>
                        <div class="mt-2 flex flex-wrap gap-1.5">
                            <span v-for="user in visibleSelected" :key="user.id" class="inline-flex items-center gap-1 rounded-full bg-white py-0.5 pe-1 ps-2.5 text-xs text-teal-dark dark:bg-navy-deep">
                                {{ user.name }}
                                <button type="button" class="flex h-4 w-4 items-center justify-center rounded-full hover:bg-teal/20" :aria-label="t('admin.emails.remove', { name: user.name })" @click="toggle(user)">
                                    <svg class="h-3 w-3" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                                </button>
                            </span>
                            <button v-if="selected.size > visibleSelected.length" type="button" class="rounded-full px-2 py-0.5 text-xs font-semibold text-teal hover:underline" @click="showAllSelected = true">
                                {{ t('admin.emails.more_selected', { count: selected.size - visibleSelected.length }) }}
                            </button>
                        </div>
                    </div>
                    <InputError :message="form.errors.audience || form.errors.user_ids" />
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
