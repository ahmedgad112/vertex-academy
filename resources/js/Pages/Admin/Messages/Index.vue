<script setup>
import AppButton from '@/Components/AppButton.vue';
import InputError from '@/Components/InputError.vue';
import SimplePagination from '@/Components/Admin/SimplePagination.vue';
import PortalLayout from '@/Layouts/PortalLayout.vue';
import { askConfirm } from '@/Composables/useConfirm';
import { useAdminLinks } from '@/Composables/useAdminLinks';
import { useLang } from '@/Composables/useLang';
import { Head, router, useForm } from '@inertiajs/vue3';
import { computed, reactive, ref, watch } from 'vue';

const props = defineProps({
    messages: { type: Object, default: () => ({ data: [], links: [] }) },
    filters: { type: Object, default: () => ({ search: '', status: '' }) },
    unread: { type: Number, default: 0 },
});

const { t, locale } = useLang();
const { links } = useAdminLinks();
const filters = reactive({ ...props.filters });

let timer = null;
const apply = () =>
    router.get(
        route('admin.messages.index'),
        { search: filters.search.trim() || undefined, status: filters.status || undefined },
        { preserveState: true, preserveScroll: true, replace: true },
    );
watch(
    () => filters.search,
    () => {
        clearTimeout(timer);
        timer = setTimeout(apply, 350);
    },
);
watch(() => filters.status, apply);

const openId = ref(null);
const replyForm = useForm({ subject: '', body: '' });

const toggle = (message) => {
    openId.value = openId.value === message.id ? null : message.id;
    replyForm.reset();
    replyForm.clearErrors();
    if (openId.value === null) {
        return;
    }
    replyForm.subject = t('admin.messages.reply_subject');
    if (!message.read) {
        message.read = true;
        router.patch(route('admin.messages.read', message.id), {}, { preserveScroll: true, preserveState: true, only: ['unread', 'unreadContactMessages'] });
    }
};

const sendReply = (message) =>
    replyForm.post(route('admin.messages.reply', message.id), {
        preserveScroll: true,
        onSuccess: () => replyForm.reset(),
    });

const remove = async (message) => {
    if (await askConfirm(t('admin.messages.delete_confirm', { name: message.name }), { confirmLabel: t('confirm.delete') })) {
        router.delete(route('admin.messages.destroy', message.id), { preserveScroll: true });
    }
};

const statuses = ['', 'unread', 'unreplied', 'replied'];
const hasFilters = computed(() => filters.search || filters.status);

const formatDate = (value) =>
    value ? new Intl.DateTimeFormat(locale.value === 'ar' ? 'ar-EG' : 'en-GB', { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(value)) : '';
</script>

<template>
    <Head :title="`${t('admin.messages.title')} · ${t('portal.admin')}`" />

    <PortalLayout portal="admin" :title="t('portal.admin')" :links="links">
        <template #header>
            <div class="min-w-0">
                <h2 class="font-display text-3xl font-semibold tracking-tight text-navy sm:text-4xl">{{ t('admin.messages.title') }}</h2>
                <p class="mt-2 max-w-2xl text-sm leading-relaxed text-navy-muted">{{ t('admin.messages.lead') }}</p>
            </div>
        </template>

        <div class="mx-auto max-w-4xl space-y-5 px-4 py-8 sm:px-6 lg:px-8">
            <section class="vx-card space-y-3 p-4 sm:p-5">
                <div class="flex flex-wrap gap-2" role="radiogroup" :aria-label="t('admin.messages.filter')">
                    <button
                        v-for="status in statuses"
                        :key="status || 'all'"
                        type="button"
                        role="radio"
                        :aria-checked="filters.status === status"
                        class="rounded-full border px-3.5 py-1.5 text-sm font-medium transition"
                        :class="filters.status === status ? 'border-teal bg-teal text-white' : 'border-navy/15 text-navy hover:border-teal/60'"
                        @click="filters.status = status"
                    >
                        {{ t(`admin.messages.status.${status || 'all'}`) }}
                        <span v-if="status === 'unread' && unread" class="ms-1 opacity-75">({{ unread }})</span>
                    </button>
                </div>
                <div class="flex gap-2">
                    <input v-model="filters.search" type="search" class="vx-input flex-1" :placeholder="t('admin.messages.search')" autocomplete="off" />
                    <button v-if="hasFilters" type="button" class="vx-btn vx-btn-ghost vx-btn-sm" @click="Object.assign(filters, { search: '', status: '' })">{{ t('admin.emails.reset_filters') }}</button>
                </div>
            </section>

            <p v-if="!messages.data.length" class="vx-card px-5 py-14 text-center text-sm text-navy-muted">{{ t('admin.messages.empty') }}</p>

            <ul v-else class="vx-card divide-y divide-navy/8 overflow-hidden">
                <li v-for="message in messages.data" :key="message.id">
                    <div class="flex items-stretch">
                        <button type="button" class="flex min-w-0 flex-1 items-start gap-3 p-4 text-start transition hover:bg-navy/[0.02]" :aria-expanded="openId === message.id" @click="toggle(message)">
                            <span class="mt-1.5 h-2.5 w-2.5 shrink-0 rounded-full" :class="message.read ? 'bg-transparent' : 'bg-teal'" :aria-label="message.read ? '' : t('admin.messages.status.unread')" />
                            <span class="min-w-0 flex-1">
                                <span class="flex flex-wrap items-center gap-2">
                                    <span class="truncate text-navy" :class="message.read ? 'font-medium' : 'font-bold'">{{ message.name }}</span>
                                    <span class="truncate text-xs text-navy-muted" dir="ltr">{{ message.email }}</span>
                                    <span v-if="message.is_member" class="rounded-full bg-navy/[0.05] px-2 py-0.5 text-[11px] text-navy-muted">{{ t('admin.messages.member') }}</span>
                                    <span v-if="message.replied_at" class="rounded-full bg-teal-mist px-2 py-0.5 text-[11px] font-semibold text-teal-dark">{{ t('admin.messages.status.replied') }}</span>
                                </span>
                                <span class="mt-1 block truncate text-sm text-navy-muted" dir="auto">{{ message.message }}</span>
                            </span>
                            <span class="shrink-0 whitespace-nowrap text-xs text-navy-muted">{{ formatDate(message.created_at) }}</span>
                        </button>
                        <button type="button" class="flex w-12 shrink-0 items-center justify-center text-navy-muted transition hover:bg-rose-500/10 hover:text-rose-600" :aria-label="t('admin.messages.delete')" @click="remove(message)">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.35 9m-4.78 0L9.26 9m9.97-3.21c.34.05.68.1 1.02.16m-1.02-.16L18.16 19.67A2.25 2.25 0 0115.92 21.75H8.08a2.25 2.25 0 01-2.24-2.08L4.77 5.79m14.46 0a48.1 48.1 0 00-3.48-.4m-12 .56c.34-.06.68-.11 1.02-.16m0 0a48.1 48.1 0 013.48-.4m7.5 0v-.92c0-1.18-.91-2.16-2.09-2.2a51.96 51.96 0 00-3.32 0c-1.18.04-2.09 1.02-2.09 2.2v.92m7.5 0a48.67 48.67 0 00-7.5 0" />
                            </svg>
                        </button>
                    </div>

                    <div v-if="openId === message.id" class="space-y-4 border-t border-navy/8 bg-navy/[0.02] px-4 py-4">
                        <p class="whitespace-pre-line text-sm leading-relaxed text-navy" dir="auto">{{ message.message }}</p>

                        <div v-if="message.replied_at" class="rounded-xl border border-teal/30 bg-teal-mist/40 p-3">
                            <p class="text-xs font-semibold text-teal-dark">{{ t('admin.messages.your_reply', { name: message.replied_by || '—', date: formatDate(message.replied_at) }) }}</p>
                            <p class="mt-1.5 whitespace-pre-line text-sm text-navy" dir="auto">{{ message.reply_body }}</p>
                        </div>

                        <form class="space-y-2" @submit.prevent="sendReply(message)">
                            <p class="text-sm font-semibold text-navy">{{ message.replied_at ? t('admin.messages.reply_again') : t('admin.messages.reply') }}</p>
                            <input v-model="replyForm.subject" type="text" class="vx-input" maxlength="200" required dir="auto" :aria-label="t('admin.emails.subject')" />
                            <InputError :message="replyForm.errors.subject" />
                            <textarea v-model="replyForm.body" rows="5" class="vx-input" maxlength="10000" required dir="auto" :placeholder="t('admin.messages.reply_placeholder')" />
                            <InputError :message="replyForm.errors.body" />
                            <div class="flex justify-end">
                                <AppButton type="submit" size="sm" :disabled="replyForm.processing">{{ replyForm.processing ? t('admin.emails.sending') : t('admin.messages.send_reply') }}</AppButton>
                            </div>
                        </form>
                    </div>
                </li>
            </ul>

            <SimplePagination :paginator="messages" :label="t('admin.activity.pages')" />
        </div>
    </PortalLayout>
</template>
