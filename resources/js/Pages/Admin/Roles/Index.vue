<script setup>
import PortalLayout from '@/Layouts/PortalLayout.vue';
import { useAdminLinks } from '@/Composables/useAdminLinks';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import AppButton from '@/Components/AppButton.vue';
import { useLang } from '@/Composables/useLang';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

const props = defineProps({
    roles: Array,
    baseRoles: Array,
    permissions: Array,
    assignable: { type: Object, default: () => ({}) },
    defaults: { type: Object, default: () => ({}) },
});

const page = usePage();
const { t } = useLang();
const { links } = useAdminLinks();

const showCreate = ref(false);
const firstBaseRole = props.baseRoles[0]?.value || 'learner';

const createForm = useForm({
    name: '',
    base_role: firstBaseRole,
    permissions: [...(props.defaults[firstBaseRole] || [])],
});

watch(
    () => createForm.base_role,
    (baseRole) => {
        createForm.permissions = [...(props.defaults[baseRole] || [])];
    },
);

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

const createGroups = computed(() => {
    const allowed = new Set(props.assignable[createForm.base_role] || []);

    return groupedPermissions.value
        .map((bucket) => ({ ...bucket, items: bucket.items.filter((permission) => allowed.has(permission.value)) }))
        .filter((bucket) => bucket.items.length > 0);
});

const allCreateValues = computed(() => createGroups.value.flatMap((bucket) => bucket.items.map((permission) => permission.value)));

const toggleCreatePermission = (value, enabled) => {
    const next = new Set(createForm.permissions);
    enabled ? next.add(value) : next.delete(value);
    createForm.permissions = [...next];
};

const selectAllCreate = () => {
    createForm.permissions = [...allCreateValues.value];
};

const clearAllCreate = () => {
    createForm.permissions = [];
};

const createRole = () => {
    createForm.post(route('admin.roles.store'), {
        preserveScroll: true,
        onSuccess: () => {
            createForm.reset('name');
            createForm.permissions = [...(props.defaults[createForm.base_role] || [])];
            showCreate.value = false;
        },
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

            <!-- Create Role -->
            <div class="vx-card p-5 sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 class="font-display text-lg font-semibold text-navy">{{ t('admin.roles.create') }}</h3>
                        <p v-if="!showCreate" class="mt-1 text-sm text-navy-muted">{{ t('admin.roles.create_hint') }}</p>
                    </div>
                    <AppButton v-if="!showCreate" type="button" size="sm" @click="showCreate = true">{{ t('admin.roles.create') }}</AppButton>
                    <button v-else type="button" class="text-sm font-semibold text-navy-muted hover:text-navy" @click="showCreate = false">{{ t('common.cancel') }}</button>
                </div>

                <form v-if="showCreate" class="mt-5 space-y-5" @submit.prevent="createRole">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <InputLabel for="role_name" :value="t('admin.roles.role_name')" class="text-xs font-semibold uppercase tracking-[0.1em] text-navy-muted" />
                            <input
                                id="role_name"
                                v-model="createForm.name"
                                type="text"
                                class="mt-1.5 w-full rounded-xl border-navy/10 bg-ivory/70 py-2.5 px-3.5 text-sm text-navy placeholder:text-navy-muted/70 shadow-sm transition focus:border-teal/40 focus:bg-white focus:ring-2 focus:ring-teal/20"
                                maxlength="80"
                                required
                                dir="auto"
                            />
                            <InputError class="mt-2" :message="createForm.errors.name" />
                        </div>
                        <div>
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
                    </div>

                    <div>
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="text-sm font-semibold text-navy">
                                {{ t('admin.roles.choose_permissions') }}
                                <span class="ms-1 text-xs font-normal text-navy-muted">({{ t('admin.roles.chosen_count', { count: createForm.permissions.length, total: allCreateValues.length }) }})</span>
                            </p>
                            <div class="flex gap-3 text-xs font-semibold">
                                <button type="button" class="text-teal hover:underline" @click="selectAllCreate">{{ t('admin.roles.select_all') }}</button>
                                <button type="button" class="text-navy-muted hover:underline" @click="clearAllCreate">{{ t('admin.roles.clear_all') }}</button>
                            </div>
                        </div>

                        <div class="mt-3 grid gap-4 md:grid-cols-2">
                            <fieldset v-for="bucket in createGroups" :key="bucket.group" class="rounded-xl border border-navy/10 p-3.5">
                                <legend class="px-1.5 text-xs font-semibold uppercase tracking-[0.14em] text-navy-muted">{{ bucket.group }}</legend>
                                <label
                                    v-for="permission in bucket.items"
                                    :key="permission.value"
                                    class="flex cursor-pointer items-center justify-between gap-3 rounded-lg px-2 py-2 transition hover:bg-teal-mist/40"
                                >
                                    <span class="text-sm text-navy">{{ permission.label }}</span>
                                    <input
                                        type="checkbox"
                                        class="h-4 w-4 shrink-0 rounded border-navy/30 text-teal focus:ring-teal"
                                        :checked="createForm.permissions.includes(permission.value)"
                                        @change="toggleCreatePermission(permission.value, $event.target.checked)"
                                    />
                                </label>
                            </fieldset>
                        </div>
                        <InputError class="mt-2" :message="createForm.errors.permissions" />
                    </div>

                    <div class="flex justify-end">
                        <AppButton type="submit" :disabled="createForm.processing">{{ t('admin.roles.create_with_permissions') }}</AppButton>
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
