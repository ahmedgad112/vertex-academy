<script setup>
import PortalLayout from '@/Layouts/PortalLayout.vue';
import { useAdminLinks } from '@/Composables/useAdminLinks';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import AppButton from '@/Components/AppButton.vue';
import { useLang } from '@/Composables/useLang';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    roles: Array,
    baseRoles: Array,
    permissions: Array,
});

const page = usePage();
const { t } = useLang();
const { links } = useAdminLinks();

const createForm = useForm({
    name: '',
    base_role: props.baseRoles[0]?.value || 'learner',
});

const groupedPermissions = computed(() => {
    const map = new Map();

    props.permissions.forEach((permission) => {
        if (!map.has(permission.group)) {
            map.set(permission.group, []);
        }

        map.get(permission.group).push(permission);
    });

    return [...map.entries()].map(([group, items]) => ({ group, items }));
});

const createRole = () => {
    createForm.post(route('admin.roles.store'), {
        preserveScroll: true,
        onSuccess: () => createForm.reset('name'),
    });
};

const updateRolePermissions = (role, permissionValue, enabled) => {
    const next = new Set(role.permissions);

    if (enabled) {
        next.add(permissionValue);
    } else {
        next.delete(permissionValue);
    }

    role.permissions = [...next];

    useForm({ permissions: role.permissions }).patch(route('admin.roles.permissions.update', role.id), {
        preserveScroll: true,
    });
};
</script>

<template>
    <Head :title="t('admin.roles.head')" />

    <PortalLayout portal="admin" :title="t('portal.admin')" :links="links">
        <template #header>
            <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div class="min-w-0">
                    <p class="text-xs font-semibold uppercase tracking-[0.2em] text-gold-muted rtl:tracking-normal">
                        {{ t('portal.section.users') }}
                    </p>
                    <h2 class="mt-1 font-display text-3xl font-semibold tracking-tight text-navy sm:text-4xl">
                        {{ t('admin.roles.title') }}
                    </h2>
                    <p class="mt-2 max-w-2xl text-sm leading-relaxed text-navy-muted">{{ t('admin.roles.lead') }}</p>
                </div>
            </div>
        </template>

        <div class="space-y-5 px-4 py-8 sm:px-6 lg:px-8">
            <div
                v-if="page.props.flash?.success"
                class="rounded-xl border border-teal/30 bg-teal-mist px-4 py-3 text-sm text-teal-dark"
            >
                {{ page.props.flash.success }}
            </div>

            <!-- Create Role Form -->
            <div class="vx-card p-5 sm:p-6">
                <h3 class="mb-4 font-display text-lg font-semibold text-navy">{{ t('admin.roles.create') }}</h3>
                <form class="grid gap-4 sm:grid-cols-3" @submit.prevent="createRole">
                    <div class="sm:col-span-1">
                        <InputLabel for="role_name" :value="t('admin.roles.role_name')" class="text-xs font-semibold uppercase tracking-[0.1em] text-navy-muted" />
                        <input
                            id="role_name"
                            v-model="createForm.name"
                            type="text"
                            class="mt-1.5 w-full rounded-xl border-navy/10 bg-ivory/70 py-2.5 px-3.5 text-sm text-navy placeholder:text-navy-muted/70 shadow-sm transition focus:border-teal/40 focus:bg-white focus:ring-2 focus:ring-teal/20"
                            maxlength="80"
                            required
                        />
                        <InputError class="mt-2" :message="createForm.errors.name" />
                    </div>
                    <div class="sm:col-span-1">
                        <InputLabel for="base_role" :value="t('admin.roles.base_portal')" class="text-xs font-semibold uppercase tracking-[0.1em] text-navy-muted" />
                        <select
                            id="base_role"
                            v-model="createForm.base_role"
                            class="mt-1.5 w-full rounded-xl border-navy/10 bg-ivory/70 py-2.5 px-3.5 text-sm text-navy shadow-sm transition focus:border-teal/40 focus:bg-white focus:ring-2 focus:ring-teal/20"
                        >
                            <option v-for="baseRole in baseRoles" :key="baseRole.value" :value="baseRole.value">
                                {{ baseRole.label }}
                            </option>
                        </select>
                        <InputError class="mt-2" :message="createForm.errors.base_role" />
                    </div>
                    <div class="sm:col-span-1 sm:self-end">
                        <AppButton type="submit" :disabled="createForm.processing" size="sm">
                            {{ t('admin.roles.create') }}
                        </AppButton>
                    </div>
                </form>
            </div>

            <!-- Role Cards -->
            <div class="grid gap-4 xl:grid-cols-2">
                <section v-for="role in roles" :key="role.id" class="vx-card overflow-hidden">
                    <!-- Role header -->
                    <div class="border-b border-navy/8 bg-gradient-to-br from-ivory via-white to-teal-mist/30 px-5 py-5 sm:px-6">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <h3 class="font-display text-xl font-semibold tracking-tight text-navy">{{ role.name }}</h3>
                                <p class="mt-1 text-xs font-semibold uppercase tracking-[0.14em] text-navy-muted">
                                    {{ baseRoles.find((item) => item.value === role.base_role)?.label || role.base_role }}
                                    <span v-if="role.is_system" class="ms-2 rounded-full bg-gold/20 px-2 py-0.5 text-[0.6rem] text-gold-muted">
                                        {{ t('admin.roles.system_role') }}
                                    </span>
                                </p>
                            </div>
                            <span class="shrink-0 rounded-full bg-navy/[0.06] px-2.5 py-1 text-xs font-semibold text-navy">
                                {{ role.permissions?.length || 0 }}
                            </span>
                        </div>
                    </div>

                    <!-- Permissions -->
                    <div class="divide-y divide-navy/8 px-5 pb-5 sm:px-6">
                        <div v-for="bucket in groupedPermissions" :key="bucket.group" class="pt-4">
                            <p class="mb-2.5 text-[0.65rem] font-semibold uppercase tracking-[0.16em] text-teal">
                                {{ bucket.group }}
                            </p>
                            <div class="space-y-2">
                                <label
                                    v-for="permission in bucket.items"
                                    :key="permission.value"
                                    class="flex cursor-pointer items-center justify-between gap-3 rounded-lg px-3 py-2 text-sm transition hover:bg-teal-mist/30"
                                >
                                    <span class="text-navy">{{ permission.label }}</span>
                                    <input
                                        type="checkbox"
                                        :checked="role.permissions.includes(permission.value)"
                                        class="h-4 w-4 rounded border-navy/20 text-teal focus:ring-teal/30"
                                        @change="updateRolePermissions(role, permission.value, $event.target.checked)"
                                    />
                                </label>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </PortalLayout>
</template>
