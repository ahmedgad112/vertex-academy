<script setup>
import AppButton from '@/Components/AppButton.vue';
import ViewModeToggle from '@/Components/ViewModeToggle.vue';
import PortalLayout from '@/Layouts/PortalLayout.vue';
import { useAdminLinks } from '@/Composables/useAdminLinks';
import { useListViewMode } from '@/Composables/useListViewMode';
import { useLang } from '@/Composables/useLang';
import { Head, router, usePage } from '@inertiajs/vue3';
import { ref, watch } from 'vue';

const props = defineProps({
    users: Object,
    filters: Object,
    roles: Array,
    can: Object,
});

const page = usePage();
const search = ref(props.filters.search || '');
const { links } = useAdminLinks();
const { t } = useLang();
const { viewMode } = useListViewMode('admin.users');

const applyFilters = (extra = {}) => {
    router.get(
        route('admin.users.index'),
        {
            role: props.filters.role || undefined,
            search: search.value || undefined,
            ...extra,
        },
        { preserveState: true, replace: true },
    );
};

watch(search, (value, oldValue) => {
    if (value === oldValue) {
        return;
    }

    clearTimeout(window.__userSearchTimer);
    window.__userSearchTimer = setTimeout(() => applyFilters(), 350);
});

const destroyUser = (user) => {
    if (! confirm(`Delete ${user.name}? This cannot be undone.`)) {
        return;
    }

    router.delete(route('admin.users.destroy', user.id));
};

const loginAs = (user) => {
    router.post(route('admin.users.impersonate', user.id));
};
</script>

<template>
    <Head title="Users & Permissions · Admin" />

    <PortalLayout portal="admin" :title="t('portal.admin')" :links="links">
        <template #header>
            <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.2em] text-gold-muted rtl:tracking-normal">
                        Access control
                    </p>
                    <h2 class="mt-1 font-display text-3xl font-semibold text-navy">Users</h2>
                </div>
                <AppButton v-if="can.create" :href="route('admin.users.create')" size="sm">
                    Add user
                </AppButton>
            </div>
        </template>

        <div class="px-4 py-8 sm:px-6 lg:px-8">
            <div
                v-if="page.props.flash?.success"
                class="mb-5 border border-teal/30 bg-teal-mist px-4 py-3 text-sm text-teal-dark"
            >
                {{ page.props.flash.success }}
            </div>

            <div class="mb-5 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                <div class="flex flex-wrap gap-2">
                    <AppButton :href="route('admin.users.index')" variant="tab" :active="true">{{ t('portal.users_list') }}</AppButton>
                    <AppButton :href="route('admin.users.applicants')" variant="tab">{{ t('portal.applicants') }}</AppButton>
                    <AppButton :href="route('admin.users.roles.index')" variant="tab">{{ t('portal.roles') }}</AppButton>
                </div>

                <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                    <div class="flex flex-wrap gap-2">
                        <AppButton variant="tab" :active="!filters.role" @click="applyFilters({ role: undefined })">
                            {{ t('admin.all') }}
                        </AppButton>
                        <AppButton
                            v-for="role in roles"
                            :key="role.value"
                            variant="tab"
                            :active="filters.role === role.value"
                            @click="applyFilters({ role: role.value })"
                        >
                            {{ role.label }}
                        </AppButton>
                    </div>

                    <ViewModeToggle v-model="viewMode" />

                    <input
                        v-model="search"
                        type="search"
                        :placeholder="t('admin.users.search_placeholder')"
                        class="w-full rounded-sm border-navy/15 text-sm sm:w-72"
                    />
                </div>
            </div>

            <div v-if="viewMode === 'cards'" class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                <article
                    v-for="user in users.data"
                    :key="user.id"
                    class="border border-navy/10 bg-white p-5"
                >
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="truncate font-display text-xl font-semibold text-navy">{{ user.name }}</p>
                            <p class="mt-1 truncate text-sm text-navy-muted">{{ user.email }}</p>
                        </div>
                        <span
                            class="shrink-0 rounded-sm px-2 py-1 text-[0.65rem] font-semibold uppercase tracking-[0.12em]"
                            :class="user.is_active ? 'bg-teal-mist text-teal-dark' : 'bg-red-50 text-red-700'"
                        >
                            {{ user.is_active ? t('applicants.active') : t('applicants.inactive') }}
                        </span>
                    </div>

                    <dl class="mt-4 space-y-2 text-sm">
                        <div class="flex justify-between gap-3">
                            <dt class="text-navy-muted">{{ t('applicants.role') }}</dt>
                            <dd class="text-navy">{{ user.role_label }}</dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-navy-muted">{{ t('applicants.id_passport') }}</dt>
                            <dd class="font-mono text-navy">{{ user.id_passport || '—' }}</dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-navy-muted">{{ t('applicants.applications') }}</dt>
                            <dd class="text-navy">{{ user.applications_count || 0 }}</dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-navy-muted">{{ t('applicants.batch') }}</dt>
                            <dd class="text-navy">{{ user.batch || '—' }}</dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-navy-muted">{{ t('applicants.joined') }}</dt>
                            <dd class="text-navy">{{ user.created_at || '—' }}</dd>
                        </div>
                    </dl>

                    <div class="mt-4 flex flex-wrap gap-2">
                        <AppButton
                            v-if="can.impersonate && page.props.auth.user.id !== user.id && user.is_active"
                            variant="soft"
                            size="sm"
                            @click="loginAs(user)"
                        >
                            <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path d="M10 2a4 4 0 100 8 4 4 0 000-8zM2 15a6 6 0 0112 0v1H2v-1z" />
                                <path d="M15.5 8.5a.75.75 0 01.75.75V11h1.75a.75.75 0 010 1.5H16.25v1.75a.75.75 0 01-1.5 0V12.5H13a.75.75 0 010-1.5h1.75V9.25a.75.75 0 01.75-.75z" />
                            </svg>
                            {{ t('impersonation.login_as') }}
                        </AppButton>
                        <AppButton :href="route('admin.users.edit', user.id)" variant="ghost" size="sm">
                            Edit
                        </AppButton>
                        <AppButton
                            v-if="page.props.auth.user.id !== user.id"
                            variant="danger-ghost"
                            size="sm"
                            @click="destroyUser(user)"
                        >
                            Delete
                        </AppButton>
                    </div>
                </article>
            </div>

            <div v-else class="overflow-x-auto border border-navy/10 bg-white">
                <table class="min-w-full divide-y divide-navy/10 text-start text-sm">
                    <thead class="bg-ivory">
                        <tr>
                            <th class="px-4 py-3 font-semibold text-navy">{{ t('admin.users.col.name') }}</th>
                            <th class="px-4 py-3 font-semibold text-navy">{{ t('applicants.role') }}</th>
                            <th class="px-4 py-3 font-semibold text-navy">{{ t('applicants.id_passport') }}</th>
                            <th class="px-4 py-3 font-semibold text-navy">{{ t('admin.users.col.status') }}</th>
                            <th class="px-4 py-3 font-semibold text-navy">{{ t('applicants.applications') }}</th>
                            <th class="px-4 py-3 font-semibold text-navy">{{ t('applicants.joined') }}</th>
                            <th class="px-4 py-3 font-semibold text-navy">{{ t('applicants.action') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-navy/10">
                        <tr v-for="user in users.data" :key="user.id">
                            <td class="px-4 py-3">
                                <p class="font-medium text-navy">{{ user.name }}</p>
                                <p class="text-xs text-navy-muted">{{ user.email }}</p>
                            </td>
                            <td class="px-4 py-3">
                                <span class="rounded-sm bg-teal-mist px-2 py-1 text-xs font-semibold text-teal-dark">
                                    {{ user.role_label }}
                                </span>
                            </td>
                            <td class="px-4 py-3 font-mono text-navy">
                                {{ user.id_passport || '—' }}
                            </td>
                            <td class="px-4 py-3">
                                <span
                                    class="rounded-sm px-2 py-1 text-xs font-semibold"
                                    :class="user.is_active ? 'bg-teal-mist text-teal-dark' : 'bg-red-50 text-red-700'"
                                >
                                    {{ user.is_active ? t('applicants.active') : t('applicants.inactive') }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-navy-muted">
                                <span v-if="user.applications_count">{{ user.applications_count }}</span>
                                <span v-else>—</span>
                                <span v-if="user.batch" class="ms-1 text-xs">({{ user.batch }})</span>
                            </td>
                            <td class="px-4 py-3 text-navy-muted">{{ user.created_at }}</td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap gap-2">
                                    <AppButton
                                        v-if="can.impersonate && page.props.auth.user.id !== user.id && user.is_active"
                                        variant="soft"
                                        size="sm"
                                        @click="loginAs(user)"
                                    >
                                        <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                            <path d="M10 2a4 4 0 100 8 4 4 0 000-8zM2 15a6 6 0 0112 0v1H2v-1z" />
                                            <path d="M15.5 8.5a.75.75 0 01.75.75V11h1.75a.75.75 0 010 1.5H16.25v1.75a.75.75 0 01-1.5 0V12.5H13a.75.75 0 010-1.5h1.75V9.25a.75.75 0 01.75-.75z" />
                                        </svg>
                                        {{ t('impersonation.login_as') }}
                                    </AppButton>
                                    <AppButton :href="route('admin.users.edit', user.id)" variant="ghost" size="sm">
                                        Edit
                                    </AppButton>
                                    <AppButton
                                        v-if="page.props.auth.user.id !== user.id"
                                        variant="danger-ghost"
                                        size="sm"
                                        @click="destroyUser(user)"
                                    >
                                        Delete
                                    </AppButton>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </PortalLayout>
</template>
