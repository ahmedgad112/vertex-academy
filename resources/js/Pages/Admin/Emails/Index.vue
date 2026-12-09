<script setup>
import { askConfirm } from "@/Composables/useConfirm";
import AppButton from "@/Components/AppButton.vue";
import InputError from "@/Components/InputError.vue";
import PortalLayout from "@/Layouts/PortalLayout.vue";
import { useAdminLinks } from "@/Composables/useAdminLinks";
import { useLang } from "@/Composables/useLang";
import { Head, router, useForm, usePage } from "@inertiajs/vue3";
import { computed, nextTick, onMounted, reactive, ref, watch } from "vue";

const props = defineProps({
    groupCounts: { type: Object, default: () => ({}) },
    history: { type: Array, default: () => [] },
    maxBody: { type: Number, default: 10000 },
    courses: { type: Array, default: () => [] },
    noPasswordCount: { type: Number, default: 0 },
    templates: { type: Array, default: () => [] },
    savedTemplates: { type: Array, default: () => [] },
    placeholders: { type: Array, default: () => [] },
});

const page = usePage();
const { t, locale } = useLang();
const { links } = useAdminLinks();

const ROLE_FILTERS = ["", "learner", "instructor", "admin"];

const form = useForm({
    generate_missing: false,
    audience: "selected",
    user_ids: [],
    subject: "",
    body: "",
});

const filters = reactive({
    search: "",
    role: "",
    course_id: "",
    no_password: false,
});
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
        const { data } = await window.axios.get(
            route("admin.emails.recipients"),
            {
                params: {
                    search: filters.search || undefined,
                    role: filters.role || undefined,
                    course_id: filters.course_id || undefined,
                    no_password: filters.no_password ? 1 : undefined,
                },
            },
        );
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
watch(() => [filters.role, filters.course_id, filters.no_password], loadUsers);
watch(
    () => filters.search,
    () => {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(loadUsers, 250);
    },
);

const roleCount = (role) =>
    (role === ""
        ? props.groupCounts.everyone
        : props.groupCounts[`${role}s`]) ?? 0;

const isSelected = (user) => selected.value.has(user.id);

const toggle = (user) => {
    const next = new Map(selected.value);
    next.has(user.id) ? next.delete(user.id) : next.set(user.id, user);
    selected.value = next;
    form.clearErrors("audience", "user_ids");
};

const allListedSelected = computed(
    () =>
        listed.value.length > 0 &&
        listed.value.every((user) => selected.value.has(user.id)),
);

const toggleAllListed = () => {
    const next = new Map(selected.value);
    if (allListedSelected.value) {
        listed.value.forEach((user) => next.delete(user.id));
    } else {
        listed.value.forEach((user) => next.set(user.id, user));
    }
    selected.value = next;
    form.clearErrors("audience", "user_ids");
};

const clearSelection = () => {
    selected.value = new Map();
    showAllSelected.value = false;
};

const resetFilters = () => {
    filters.search = "";
    filters.role = "";
    filters.course_id = "";
    filters.no_password = false;
};

const hasFilters = computed(
    () =>
        filters.search !== "" ||
        filters.role !== "" ||
        filters.course_id !== "" ||
        filters.no_password,
);

const selectedUsers = computed(() => [...selected.value.values()]);
const visibleSelected = computed(() =>
    showAllSelected.value
        ? selectedUsers.value
        : selectedUsers.value.slice(0, 12),
);

const recipientCount = computed(() => selected.value.size);

const send = async () => {
    if (recipientCount.value === 0) {
        form.setError("audience", t("admin.emails.no_recipients"));

        return;
    }

    const recipients = selectedUsers.value;
    let generateMissing = false;

    if (resetsPasswords.value) {
        const missing = recipients.filter((user) => !user.has_password);

        if (missing.length) {
            const names = missing
                .slice(0, 6)
                .map((user) => user.name)
                .join(", ");
            const more =
                missing.length > 6
                    ? ` ${t("admin.emails.more_selected", { count: missing.length - 6 })}`
                    : "";

            const generate = await askConfirm(
                `${t("admin.emails.no_password_alert", { count: missing.length })} ${names}${more}`,
                {
                    title: t("admin.emails.no_password_title"),
                    tone: "warning",
                    confirmLabel: t("admin.emails.generate_and_send", {
                        count: missing.length,
                    }),
                },
            );

            if (!generate) {
                return;
            }

            generateMissing = true;
        }
    }

    const question = resetsPasswords.value
        ? t("admin.emails.confirm_passwords", { count: recipients.length })
        : t("admin.emails.confirm", { count: recipients.length });
    const confirmed = await askConfirm(question, {
        title: t("admin.emails.confirm_title"),
        confirmLabel: t("admin.emails.send"),
        tone: resetsPasswords.value ? "warning" : "primary",
    });
    if (!confirmed) {
        return;
    }

    form.user_ids = recipients.map((user) => user.id);
    form.generate_missing = generateMissing;
    form.post(route("admin.emails.store"), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            clearSelection();
            activeTemplate.value = null;
        },
    });
};

const templateLang = ref(locale.value === "ar" ? "ar" : "en");
const activeTemplate = ref(null);
const bodyField = ref(null);

const applyTemplate = async (key, subject, body) => {
    if (
        (form.subject || form.body) &&
        activeTemplate.value !== key &&
        !(await askConfirm(t("admin.emails.replace_confirm"), {
            tone: "primary",
            confirmLabel: t("admin.emails.replace"),
        }))
    ) {
        return;
    }
    activeTemplate.value = key;
    form.subject = subject;
    form.body = body;
};

const useBuiltIn = (template) => {
    const content = template[templateLang.value];
    applyTemplate(`built-${template.key}`, content.subject, content.body);
};

const prepareLoginForMissing = async () => {
    Object.assign(filters, {
        search: "",
        role: "",
        course_id: "",
        no_password: true,
    });
    await loadUsers();

    const next = new Map(selected.value);
    listed.value.forEach((user) => next.set(user.id, user));
    selected.value = next;
    form.clearErrors("audience", "user_ids");

    const loginTemplate = props.templates.find(
        (template) => template.key === "login_details",
    );
    if (loginTemplate) {
        await useBuiltIn(loginTemplate);
    }
};

watch(templateLang, () => {
    const current = props.templates.find(
        (template) => `built-${template.key}` === activeTemplate.value,
    );
    if (current) {
        form.subject = current[templateLang.value].subject;
        form.body = current[templateLang.value].body;
    }
});

const useSaved = (template) =>
    applyTemplate(`saved-${template.id}`, template.subject, template.body);

const insertPlaceholder = async (placeholder) => {
    const field = bodyField.value;
    const start = field?.selectionStart ?? form.body.length;
    const end = field?.selectionEnd ?? form.body.length;
    form.body = form.body.slice(0, start) + placeholder + form.body.slice(end);
    await nextTick();
    field?.focus();
    field?.setSelectionRange(
        start + placeholder.length,
        start + placeholder.length,
    );
};

const resetsPasswords = computed(() =>
    `${form.subject} ${form.body}`.includes("{password}"),
);

const templateName = ref("");
const savingTemplate = ref(false);
const saveTemplate = () => {
    if (
        !templateName.value.trim() ||
        !form.subject.trim() ||
        !form.body.trim()
    ) {
        form.setError("template", t("admin.emails.template_needs"));

        return;
    }
    savingTemplate.value = true;
    router.post(
        route("admin.emails.templates.store"),
        { name: templateName.value, subject: form.subject, body: form.body },
        {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => {
                templateName.value = "";
                form.clearErrors("template");
            },
            onError: (errors) =>
                form.setError("template", Object.values(errors)[0]),
            onFinish: () => (savingTemplate.value = false),
        },
    );
};

const deleteTemplate = async (template) => {
    if (
        await askConfirm(
            t("admin.emails.template_delete_confirm", { name: template.name }),
            { confirmLabel: t("confirm.delete") },
        )
    ) {
        router.delete(route("admin.emails.templates.destroy", template.id), {
            preserveScroll: true,
            preserveState: true,
        });
    }
};

const deleteEmail = async (email) => {
    if (
        await askConfirm(t("admin.emails.delete_confirm"), {
            confirmLabel: t("confirm.delete"),
        })
    ) {
        router.delete(route("admin.emails.destroy", email.id), {
            preserveScroll: true,
            preserveState: true,
        });
    }
};

const clearHistory = async () => {
    if (
        await askConfirm(t("admin.emails.clear_confirm"), {
            confirmLabel: t("admin.emails.clear_history"),
        })
    ) {
        router.delete(route("admin.emails.clear"), {
            preserveScroll: true,
            preserveState: true,
        });
    }
};

const openId = ref(null);
const sentTo = reactive({});
const sentToFilter = ref("all");

const toggleEmail = async (email) => {
    openId.value = openId.value === email.id ? null : email.id;
    sentToFilter.value = "all";
    if (openId.value === null || sentTo[email.id]) {
        return;
    }
    sentTo[email.id] = { loading: true, list: [] };
    try {
        const { data } = await window.axios.get(
            route("admin.emails.sent-to", email.id),
        );
        sentTo[email.id] = { loading: false, list: data.recipients };
    } catch {
        sentTo[email.id] = { loading: false, list: [], failed: true };
    }
};

const shownRecipients = (emailId) =>
    (sentTo[emailId]?.list ?? []).filter((recipient) =>
        sentToFilter.value === "all"
            ? true
            : sentToFilter.value === "sent"
              ? recipient.status === "sent"
              : recipient.status !== "sent",
    );

const selectedWithoutPassword = computed(
    () => selectedUsers.value.filter((user) => !user.has_password).length,
);

const formatDate = (value) =>
    value
        ? new Date(value).toLocaleString(
              locale.value === "ar" ? "ar-EG" : "en-GB",
              { dateStyle: "medium", timeStyle: "short" },
          )
        : "";
</script>

<template>
    <Head :title="`${t('admin.emails.title')} · ${t('portal.admin')}`" />

    <PortalLayout portal="admin" :title="t('portal.admin')" :links="links">
        <template #header>
            <h2
                class="font-display text-3xl font-semibold tracking-tight text-navy sm:text-4xl"
            >
                {{ t("admin.emails.title") }}
            </h2>
            <p class="mt-2 max-w-2xl text-sm leading-relaxed text-navy-muted">
                {{ t("admin.emails.lead") }}
            </p>
        </template>

        <div class="max-w-4xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">
            <div
                v-if="page.props.flash?.success"
                class="rounded-xl border border-teal/30 bg-teal-mist px-4 py-3 text-sm text-teal-dark"
            >
                {{ page.props.flash.success }}
            </div>

            <form class="vx-card space-y-5 p-4 sm:p-6" @submit.prevent="send">
                <div class="space-y-3">
                    <div
                        class="flex flex-wrap items-center justify-between gap-2"
                    >
                        <p class="text-sm font-semibold text-navy">
                            {{ t("admin.emails.to") }}
                        </p>
                        <button
                            v-if="hasFilters"
                            type="button"
                            class="text-xs font-semibold text-teal hover:underline"
                            @click="resetFilters"
                        >
                            {{ t("admin.emails.reset_filters") }}
                        </button>
                    </div>

                    <div
                        class="flex flex-wrap gap-2"
                        role="radiogroup"
                        :aria-label="t('admin.emails.filter_role')"
                    >
                        <button
                            v-for="role in ROLE_FILTERS"
                            :key="role || 'all'"
                            type="button"
                            role="radio"
                            :aria-checked="filters.role === role"
                            class="rounded-full border px-3.5 py-1.5 text-sm font-medium transition"
                            :class="
                                filters.role === role
                                    ? 'border-teal bg-teal text-white'
                                    : 'border-navy/15 text-navy hover:border-teal/60'
                            "
                            @click="filters.role = role"
                        >
                            {{ t(`admin.emails.role_filter.${role || "all"}`) }}
                            <span class="ms-1 opacity-75"
                                >({{ roleCount(role) }})</span
                            >
                        </button>
                    </div>

                    <div
                        v-if="noPasswordCount > 0"
                        class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-amber-500/40 bg-amber-500/10 px-4 py-3"
                    >
                        <p
                            class="text-sm font-medium text-amber-950 dark:text-amber-100"
                        >
                            {{
                                t("admin.emails.no_password_banner", {
                                    count: noPasswordCount,
                                })
                            }}
                        </p>
                        <AppButton
                            type="button"
                            size="sm"
                            @click="prepareLoginForMissing"
                        >
                            {{ t("admin.emails.prepare_login_all") }}
                        </AppButton>
                    </div>

                    <div class="grid gap-2 sm:grid-cols-[1fr_minmax(0,16rem)]">
                        <input
                            v-model="filters.search"
                            type="search"
                            class="vx-input"
                            :placeholder="t('admin.emails.search')"
                            autocomplete="off"
                        />
                        <select
                            v-model="filters.course_id"
                            class="vx-input"
                            :aria-label="t('admin.emails.filter_course')"
                        >
                            <option value="">
                                {{ t("admin.emails.any_course") }}
                            </option>
                            <option
                                v-for="course in courses"
                                :key="course.id"
                                :value="course.id"
                            >
                                {{ course.title }}
                            </option>
                        </select>
                    </div>

                    <div
                        class="overflow-hidden rounded-xl border border-navy/10"
                    >
                        <div
                            class="flex flex-wrap items-center justify-between gap-2 border-b border-navy/10 bg-navy/[0.03] px-3 py-2"
                        >
                            <label
                                class="flex cursor-pointer items-center gap-2 text-sm font-medium text-navy"
                            >
                                <input
                                    type="checkbox"
                                    class="h-4 w-4 rounded border-navy/30 text-teal focus:ring-teal"
                                    :checked="allListedSelected"
                                    :disabled="!listed.length"
                                    @change="toggleAllListed"
                                />
                                {{
                                    t("admin.emails.select_all_shown", {
                                        count: listed.length,
                                    })
                                }}
                            </label>
                            <span class="text-xs text-navy-muted">
                                {{
                                    loading
                                        ? t("admin.emails.loading")
                                        : t("admin.emails.matching", {
                                              count: listedTotal,
                                          })
                                }}
                            </span>
                        </div>
                        <ul
                            class="max-h-80 divide-y divide-navy/8 overflow-y-auto"
                            :class="{ 'opacity-60': loading }"
                        >
                            <li
                                v-if="!listed.length && !loading"
                                class="px-4 py-6 text-center text-sm text-navy-muted"
                            >
                                {{ t("admin.emails.no_matches") }}
                            </li>
                            <li v-for="user in listed" :key="user.id">
                                <label
                                    class="flex cursor-pointer items-center gap-3 px-3 py-2.5 transition hover:bg-teal-mist/60"
                                    :class="{
                                        'bg-teal-mist/40': isSelected(user),
                                    }"
                                >
                                    <input
                                        type="checkbox"
                                        class="h-4 w-4 shrink-0 rounded border-navy/30 text-teal focus:ring-teal"
                                        :checked="isSelected(user)"
                                        @change="toggle(user)"
                                    />
                                    <span class="min-w-0 flex-1">
                                        <span
                                            class="block truncate text-sm font-medium text-navy"
                                            >{{ user.name }}</span
                                        >
                                        <span
                                            class="block truncate text-xs text-navy-muted"
                                            dir="ltr"
                                            >{{ user.email }}</span
                                        >
                                    </span>
                                    <span
                                        v-if="
                                            resetsPasswords &&
                                            !user.has_password
                                        "
                                        class="shrink-0 rounded-full bg-amber-500/10 px-2 py-0.5 text-xs font-semibold text-amber-900 dark:text-amber-200"
                                        >{{
                                            t("admin.emails.no_saved_password")
                                        }}</span
                                    >
                                    <span
                                        class="shrink-0 rounded-full bg-navy/[0.05] px-2 py-0.5 text-xs text-navy-muted"
                                        >{{ t(`roles.${user.role}`) }}</span
                                    >
                                </label>
                            </li>
                        </ul>
                    </div>

                    <div
                        v-if="selected.size"
                        class="rounded-xl bg-teal-mist/50 p-3"
                    >
                        <div
                            class="flex flex-wrap items-center justify-between gap-2"
                        >
                            <p class="text-sm font-semibold text-teal-dark">
                                {{
                                    t("admin.emails.selected", {
                                        count: selected.size,
                                    })
                                }}
                            </p>
                            <button
                                type="button"
                                class="text-xs font-semibold text-rose-600 hover:underline dark:text-rose-300"
                                @click="clearSelection"
                            >
                                {{ t("admin.emails.clear_selection") }}
                            </button>
                        </div>
                        <div class="mt-2 flex flex-wrap gap-1.5">
                            <span
                                v-for="user in visibleSelected"
                                :key="user.id"
                                class="inline-flex items-center gap-1 rounded-full bg-white py-0.5 pe-1 ps-2.5 text-xs text-teal-dark dark:bg-navy-deep"
                            >
                                {{ user.name }}
                                <button
                                    type="button"
                                    class="flex h-4 w-4 items-center justify-center rounded-full hover:bg-teal/20"
                                    :aria-label="
                                        t('admin.emails.remove', {
                                            name: user.name,
                                        })
                                    "
                                    @click="toggle(user)"
                                >
                                    <svg
                                        class="h-3 w-3"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="2.4"
                                        viewBox="0 0 24 24"
                                        aria-hidden="true"
                                    >
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            d="M6 18L18 6M6 6l12 12"
                                        />
                                    </svg>
                                </button>
                            </span>
                            <button
                                v-if="selected.size > visibleSelected.length"
                                type="button"
                                class="rounded-full px-2 py-0.5 text-xs font-semibold text-teal hover:underline"
                                @click="showAllSelected = true"
                            >
                                {{
                                    t("admin.emails.more_selected", {
                                        count:
                                            selected.size -
                                            visibleSelected.length,
                                    })
                                }}
                            </button>
                        </div>
                    </div>
                    <InputError
                        :message="form.errors.audience || form.errors.user_ids"
                    />
                </div>

                <div class="space-y-3 border-t border-navy/8 pt-5">
                    <div
                        class="flex flex-wrap items-center justify-between gap-2"
                    >
                        <p class="text-sm font-semibold text-navy">
                            {{ t("admin.emails.templates") }}
                        </p>
                        <div
                            class="inline-flex overflow-hidden rounded-lg border border-navy/15 text-xs font-semibold"
                            role="radiogroup"
                            :aria-label="t('admin.emails.template_language')"
                        >
                            <button
                                v-for="lang in ['ar', 'en']"
                                :key="lang"
                                type="button"
                                role="radio"
                                :aria-checked="templateLang === lang"
                                class="px-3 py-1.5 transition"
                                :class="
                                    templateLang === lang
                                        ? 'bg-teal text-white'
                                        : 'text-navy hover:bg-navy/[0.04]'
                                "
                                @click="templateLang = lang"
                            >
                                {{ lang === "ar" ? "العربية" : "English" }}
                            </button>
                        </div>
                    </div>
                    <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                        <button
                            v-for="template in templates"
                            :key="template.key"
                            type="button"
                            class="rounded-xl border px-3.5 py-2.5 text-start text-sm font-medium transition"
                            :class="
                                activeTemplate === `built-${template.key}`
                                    ? 'border-teal bg-teal-mist text-teal-dark'
                                    : 'border-navy/12 text-navy hover:border-teal/60'
                            "
                            @click="useBuiltIn(template)"
                        >
                            {{ template[templateLang].name }}
                        </button>
                    </div>
                    <div v-if="savedTemplates.length" class="space-y-2">
                        <p
                            class="text-xs font-semibold uppercase tracking-wide text-navy-muted"
                        >
                            {{ t("admin.emails.saved_templates") }}
                        </p>
                        <div class="flex flex-wrap gap-2">
                            <span
                                v-for="template in savedTemplates"
                                :key="template.id"
                                class="inline-flex items-center overflow-hidden rounded-full border text-sm"
                                :class="
                                    activeTemplate === `saved-${template.id}`
                                        ? 'border-teal bg-teal-mist text-teal-dark'
                                        : 'border-navy/12 text-navy'
                                "
                            >
                                <button
                                    type="button"
                                    class="py-1.5 pe-2 ps-3.5 font-medium hover:text-teal"
                                    @click="useSaved(template)"
                                >
                                    {{ template.name }}
                                </button>
                                <button
                                    type="button"
                                    class="flex h-full items-center px-2 py-1.5 text-navy-muted hover:bg-rose-500/10 hover:text-rose-600"
                                    :aria-label="
                                        t('admin.emails.template_delete', {
                                            name: template.name,
                                        })
                                    "
                                    @click="deleteTemplate(template)"
                                >
                                    <svg
                                        class="h-3.5 w-3.5"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="2.4"
                                        viewBox="0 0 24 24"
                                        aria-hidden="true"
                                    >
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            d="M6 18L18 6M6 6l12 12"
                                        />
                                    </svg>
                                </button>
                            </span>
                        </div>
                    </div>
                </div>

                <div>
                    <label
                        for="subject"
                        class="text-sm font-semibold text-navy"
                        >{{ t("admin.emails.subject") }}</label
                    >
                    <input
                        id="subject"
                        dir="auto"
                        v-model="form.subject"
                        type="text"
                        class="vx-input mt-1.5"
                        maxlength="200"
                        required
                    />
                    <InputError class="mt-1.5" :message="form.errors.subject" />
                </div>

                <div>
                    <label for="body" class="text-sm font-semibold text-navy">{{
                        t("admin.emails.body")
                    }}</label>
                    <textarea
                        id="body"
                        ref="bodyField"
                        dir="auto"
                        v-model="form.body"
                        rows="9"
                        class="vx-input mt-1.5"
                        :maxlength="maxBody"
                        required
                    />
                    <div
                        class="mt-1 flex flex-wrap justify-between gap-2 text-xs text-navy-muted"
                    >
                        <span>{{ t("admin.emails.body_hint") }}</span>
                        <span>{{ form.body.length }} / {{ maxBody }}</span>
                    </div>
                    <InputError class="mt-1.5" :message="form.errors.body" />
                    <div class="mt-3 flex flex-wrap items-center gap-2">
                        <span class="text-xs text-navy-muted">{{
                            t("admin.emails.insert")
                        }}</span>
                        <button
                            v-for="placeholder in placeholders"
                            :key="placeholder"
                            type="button"
                            class="rounded-md border border-navy/12 px-2 py-1 font-mono text-xs text-navy transition hover:border-teal hover:text-teal"
                            :title="
                                t(
                                    `admin.emails.placeholder.${placeholder.slice(1, -1)}`,
                                )
                            "
                            @click="insertPlaceholder(placeholder)"
                        >
                            {{ placeholder }}
                        </button>
                    </div>
                    <p class="mt-1.5 text-xs text-navy-muted">
                        {{ t("admin.emails.placeholders_hint") }}
                    </p>
                </div>

                <div
                    v-if="resetsPasswords"
                    class="flex gap-3 rounded-xl border border-amber-500/40 bg-amber-500/10 px-4 py-3 text-sm text-amber-950 dark:text-amber-100"
                >
                    <svg
                        class="mt-0.5 h-5 w-5 shrink-0"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.8"
                        viewBox="0 0 24 24"
                        aria-hidden="true"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="M12 9v3.75m-9.3 3.38c-.87 1.5.22 3.37 1.95 3.37h14.7c1.73 0 2.82-1.87 1.95-3.37L13.95 3.38c-.87-1.5-3.03-1.5-3.9 0L2.7 16.13zM12 15.75h.01"
                        />
                    </svg>
                    <span>
                        {{ t("admin.emails.password_warning") }}
                        <strong
                            v-if="selectedWithoutPassword"
                            class="mt-1 block"
                            >{{
                                t("admin.emails.password_missing", {
                                    count: selectedWithoutPassword,
                                })
                            }}</strong
                        >
                    </span>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <input
                        v-model="templateName"
                        type="text"
                        class="vx-input max-w-xs flex-1"
                        maxlength="120"
                        :placeholder="t('admin.emails.template_name')"
                        @keydown.enter.prevent="saveTemplate"
                    />
                    <AppButton
                        variant="outline"
                        size="sm"
                        :disabled="savingTemplate"
                        @click="saveTemplate"
                        >{{ t("admin.emails.save_template") }}</AppButton
                    >
                    <InputError
                        class="w-full"
                        :message="form.errors.template"
                    />
                </div>

                <div
                    class="flex flex-wrap items-center justify-between gap-3 border-t border-navy/8 pt-4"
                >
                    <p class="text-sm text-navy-muted">
                        {{
                            t("admin.emails.will_send", {
                                count: recipientCount,
                            })
                        }}
                    </p>
                    <AppButton type="submit" :disabled="form.processing">
                        {{
                            form.processing
                                ? t("admin.emails.sending")
                                : t("admin.emails.send")
                        }}
                    </AppButton>
                </div>
            </form>

            <section class="space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h3 class="font-display text-xl font-semibold text-navy">
                        {{ t("admin.emails.history") }}
                    </h3>
                    <AppButton
                        v-if="history.length"
                        variant="danger"
                        size="sm"
                        @click="clearHistory"
                        >{{ t("admin.emails.clear_history") }}</AppButton
                    >
                </div>
                <p
                    v-if="!history.length"
                    class="vx-card px-5 py-8 text-center text-sm text-navy-muted"
                >
                    {{ t("admin.emails.history_empty") }}
                </p>
                <ul
                    v-else
                    class="vx-card divide-y divide-navy/8 overflow-hidden"
                >
                    <li v-for="email in history" :key="email.id">
                        <div class="flex items-stretch">
                            <button
                                type="button"
                                class="flex min-w-0 flex-1 flex-wrap items-center gap-3 p-4 text-start transition hover:bg-navy/[0.02]"
                                :aria-expanded="openId === email.id"
                                @click="toggleEmail(email)"
                            >
                                <div class="min-w-0 flex-1">
                                    <p class="truncate font-semibold text-navy">
                                        {{ email.subject }}
                                        <span
                                            v-if="email.resets_passwords"
                                            class="ms-1 rounded-full bg-amber-500/10 px-2 py-0.5 align-middle text-[11px] font-semibold text-amber-900 dark:text-amber-200"
                                            >{{
                                                t("admin.emails.new_passwords")
                                            }}</span
                                        >
                                    </p>
                                    <p class="mt-0.5 text-xs text-navy-muted">
                                        {{
                                            t(
                                                `admin.emails.audience.${email.audience}`,
                                            )
                                        }}
                                        · {{ formatDate(email.sent_at)
                                        }}<span v-if="email.sender">
                                            · {{ email.sender }}</span
                                        >
                                    </p>
                                </div>
                                <span
                                    v-if="!email.finished"
                                    class="rounded-full bg-amber-500/10 px-2.5 py-1 text-xs font-semibold text-amber-900 dark:text-amber-200"
                                    >{{
                                        t("admin.emails.status_sending")
                                    }}</span
                                >
                                <template v-else>
                                    <span
                                        class="rounded-full bg-teal-mist px-2.5 py-1 text-xs font-semibold text-teal-dark"
                                        >{{
                                            t("admin.emails.sent_count", {
                                                sent: email.sent_count,
                                                total: email.recipient_count,
                                            })
                                        }}</span
                                    >
                                    <span
                                        v-if="email.failed_count"
                                        class="rounded-full bg-rose-500/10 px-2.5 py-1 text-xs font-semibold text-rose-600 dark:text-rose-300"
                                        >{{
                                            t("admin.emails.failed_count", {
                                                count: email.failed_count,
                                            })
                                        }}</span
                                    >
                                </template>
                            </button>
                            <button
                                type="button"
                                class="flex w-12 shrink-0 items-center justify-center text-navy-muted transition hover:bg-rose-500/10 hover:text-rose-600"
                                :aria-label="t('admin.emails.delete')"
                                @click="deleteEmail(email)"
                            >
                                <svg
                                    class="h-4 w-4"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.8"
                                    viewBox="0 0 24 24"
                                    aria-hidden="true"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        d="M14.74 9l-.35 9m-4.78 0L9.26 9m9.97-3.21c.34.05.68.1 1.02.16m-1.02-.16L18.16 19.67A2.25 2.25 0 0115.92 21.75H8.08a2.25 2.25 0 01-2.24-2.08L4.77 5.79m14.46 0a48.1 48.1 0 00-3.48-.4m-12 .56c.34-.06.68-.11 1.02-.16m0 0a48.1 48.1 0 013.48-.4m7.5 0v-.92c0-1.18-.91-2.16-2.09-2.2a51.96 51.96 0 00-3.32 0c-1.18.04-2.09 1.02-2.09 2.2v.92m7.5 0a48.67 48.67 0 00-7.5 0"
                                    />
                                </svg>
                            </button>
                        </div>
                        <div
                            v-if="openId === email.id"
                            class="space-y-4 border-t border-navy/8 bg-navy/[0.02] px-4 py-4"
                        >
                            <p
                                class="whitespace-pre-line text-sm leading-relaxed text-navy"
                                dir="auto"
                            >
                                {{ email.body }}
                            </p>
                            <div class="space-y-2">
                                <div
                                    class="flex flex-wrap items-center justify-between gap-2"
                                >
                                    <p class="text-sm font-semibold text-navy">
                                        {{ t("admin.emails.sent_to") }}
                                    </p>
                                    <div
                                        class="inline-flex overflow-hidden rounded-lg border border-navy/15 text-xs font-semibold"
                                    >
                                        <button
                                            v-for="option in [
                                                'all',
                                                'sent',
                                                'not_sent',
                                            ]"
                                            :key="option"
                                            type="button"
                                            class="px-3 py-1.5 transition"
                                            :class="
                                                sentToFilter === option
                                                    ? 'bg-teal text-white'
                                                    : 'text-navy hover:bg-navy/[0.04]'
                                            "
                                            @click="sentToFilter = option"
                                        >
                                            {{
                                                t(
                                                    `admin.emails.sent_to_filter.${option}`,
                                                )
                                            }}
                                        </button>
                                    </div>
                                </div>
                                <p
                                    v-if="sentTo[email.id]?.loading"
                                    class="text-sm text-navy-muted"
                                >
                                    {{ t("admin.emails.loading") }}
                                </p>
                                <p
                                    v-else-if="!sentTo[email.id]?.list.length"
                                    class="text-sm text-navy-muted"
                                >
                                    {{ t("admin.emails.sent_to_unknown") }}
                                </p>
                                <ul
                                    v-else
                                    class="max-h-72 divide-y divide-navy/8 overflow-y-auto rounded-xl border border-navy/10 bg-white dark:bg-navy-deep"
                                >
                                    <li
                                        v-for="recipient in shownRecipients(
                                            email.id,
                                        )"
                                        :key="recipient.id"
                                        class="flex flex-wrap items-center gap-3 px-3 py-2.5"
                                    >
                                        <span class="min-w-0 flex-1">
                                            <span
                                                class="block truncate text-sm font-medium text-navy"
                                                >{{ recipient.name }}</span
                                            >
                                            <span
                                                class="block truncate text-xs text-navy-muted"
                                                dir="ltr"
                                                >{{ recipient.email }}</span
                                            >
                                        </span>
                                        <span
                                            class="shrink-0 rounded-full px-2.5 py-0.5 text-xs font-semibold"
                                            :class="{
                                                'bg-teal-mist text-teal-dark':
                                                    recipient.status === 'sent',
                                                'bg-rose-500/10 text-rose-600 dark:text-rose-300':
                                                    recipient.status ===
                                                    'failed',
                                                'bg-amber-500/10 text-amber-900 dark:text-amber-200':
                                                    recipient.status ===
                                                    'skipped',
                                            }"
                                            :title="
                                                recipient.status === 'failed'
                                                    ? recipient.error
                                                    : ''
                                            "
                                        >
                                            {{
                                                t(
                                                    `admin.emails.recipient_status.${recipient.status}`,
                                                )
                                            }}
                                        </span>
                                    </li>
                                    <li
                                        v-if="!shownRecipients(email.id).length"
                                        class="px-3 py-4 text-center text-sm text-navy-muted"
                                    >
                                        {{ t("admin.emails.no_matches") }}
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </li>
                </ul>
            </section>
        </div>
    </PortalLayout>
</template>
