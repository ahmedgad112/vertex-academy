<script setup>
import PortalLayout from '@/Layouts/PortalLayout.vue';
import { useAdminLinks } from '@/Composables/useAdminLinks';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    roles: Array,
    baseRoles: Array,
    permissions: Array,
});

const page = usePage();
const { links } = useAdminLinks();

const createForm = useForm({
    name: '',
    base_role: props.baseRoles[0]?.value || 'student',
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
    createForm.post(route('admin.users.roles.store'), {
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

    useForm({ permissions: role.permissions }).patch(route('admin.users.roles.permissions.update', role.id), {
        preserveScroll: true,
    });
};
</script>

<template>
    <Head title="Roles · Admin" />

    <PortalLayout portal="admin" :title="t('portal.admin')" :links="links">
        <template #header>
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-gold-muted">Access control</p>
                <h2 class="mt-1 font-display text-3xl font-semibold text-navy">Roles</h2>
            </div>
        </template>

        <div class="space-y-6 px-4 py-8 sm:px-6 lg:px-8">
            <div v-if="page.props.flash?.success" class="max-w-4xl border border-teal/30 bg-teal-mist px-4 py-3 text-sm text-teal-dark">
                {{ page.props.flash.success }}
            </div>

            <div class="flex flex-wrap gap-2">
                <Link :href="route('admin.users.index')" class="vx-btn vx-btn-sm vx-btn-tab">
                    Users
                </Link>
                <Link :href="route('admin.users.applicants')" class="vx-btn vx-btn-sm vx-btn-tab">
                    Applicants
                </Link>
                <Link :href="route('admin.users.roles.index')" class="vx-btn vx-btn-sm vx-btn-tab vx-btn-tab-active">
                    Roles
                </Link>
            </div>

            <form class="grid max-w-4xl gap-4 border border-navy/10 bg-white p-6 sm:grid-cols-3" @submit.prevent="createRole">
                <div class="sm:col-span-1">
                    <InputLabel for="role_name" value="Role name" />
                    <input
                        id="role_name"
                        v-model="createForm.name"
                        type="text"
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-navy focus:ring-navy"
                        maxlength="80"
                        required
                    />
                    <InputError class="mt-2" :message="createForm.errors.name" />
                </div>
                <div class="sm:col-span-1">
                    <InputLabel for="base_role" value="Base portal" />
                    <select
                        id="base_role"
                        v-model="createForm.base_role"
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-navy focus:ring-navy"
                    >
                        <option v-for="baseRole in baseRoles" :key="baseRole.value" :value="baseRole.value">
                            {{ baseRole.label }}
                        </option>
                    </select>
                    <InputError class="mt-2" :message="createForm.errors.base_role" />
                </div>
                <div class="sm:col-span-1 sm:self-end">
                    <PrimaryButton :disabled="createForm.processing">Create role</PrimaryButton>
                </div>
            </form>

            <div class="grid gap-4 xl:grid-cols-2">
                <section v-for="role in roles" :key="role.id" class="border border-navy/10 bg-white p-5">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h3 class="font-display text-2xl font-semibold text-navy">{{ role.name }}</h3>
                            <p class="mt-1 text-xs uppercase tracking-[0.14em] text-navy-muted">
                                {{ role.base_role }}<span v-if="role.is_system"> · System role</span>
                            </p>
                        </div>
                    </div>

                    <div class="mt-4 space-y-4">
                        <div v-for="bucket in groupedPermissions" :key="bucket.group" class="border-t border-navy/10 pt-3">
                            <p class="text-xs font-semibold uppercase tracking-[0.14em] text-teal">{{ bucket.group }}</p>
                            <div class="mt-2 space-y-2">
                                <label
                                    v-for="permission in bucket.items"
                                    :key="permission.value"
                                    class="flex items-center justify-between gap-3 text-sm text-navy-muted"
                                >
                                    <span>{{ permission.label }}</span>
                                    <input
                                        type="checkbox"
                                        :checked="role.permissions.includes(permission.value)"
                                        class="rounded border-gray-300 text-teal focus:ring-teal"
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
