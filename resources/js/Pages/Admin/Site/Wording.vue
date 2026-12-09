<script setup>
import AppButton from '@/Components/AppButton.vue';
import PortalLayout from '@/Layouts/PortalLayout.vue';
import { useAdminLinks } from '@/Composables/useAdminLinks';
import { useLang } from '@/Composables/useLang';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, reactive, ref } from 'vue';

const props = defineProps({
    entries: { type: Array, default: () => [] },
});

const page = usePage();
const { t } = useLang();
const { links } = useAdminLinks();

const GROUPS = ['brand', 'navigation', 'home', 'pages', 'courses', 'footer'];

/** Current values in the form, starting from the override or the original wording. */
const values = reactive(Object.fromEntries(props.entries.map((entry) => [entry.key, { en: entry.en ?? entry.default_en, ar: entry.ar ?? entry.default_ar }])));
const initial = JSON.parse(JSON.stringify(values));

const search = ref('');
const activeGroup = ref('home');
const saving = ref(false);

const changedKeys = computed(() =>
    props.entries.map((entry) => entry.key).filter((key) => values[key].en !== initial[key].en || values[key].ar !== initial[key].ar),
);

const visibleEntries = computed(() => {
    const term = search.value.trim().toLowerCase();

    return props.entries.filter((entry) => {
        if (!term) {
            return entry.group === activeGroup.value;
        }
        const current = values[entry.key];
        return `${entry.key} ${current.en} ${current.ar} ${entry.default_en} ${entry.default_ar}`.toLowerCase().includes(term);
    });
});

const isCustomized = (entry) => values[entry.key].en !== entry.default_en || values[entry.key].ar !== entry.default_ar;

const restore = (entry) => {
    values[entry.key].en = entry.default_en;
    values[entry.key].ar = entry.default_ar;
};

const groupCount = (group) => props.entries.filter((entry) => entry.group === group).length;

const save = () => {
    saving.value = true;
    router.put(
        route('admin.site.wording.update'),
        { entries: changedKeys.value.map((key) => ({ key, en: values[key].en, ar: values[key].ar })) },
        {
            preserveScroll: true,
            onSuccess: () => Object.assign(initial, JSON.parse(JSON.stringify(values))),
            onFinish: () => (saving.value = false),
        },
    );
};

/** Long texts get a textarea, short labels a single line. */
const isLong = (entry) => Math.max(entry.default_en.length, entry.default_ar.length) > 70;
</script>

<template>
    <Head :title="`${t('admin.wording.title')} · ${t('portal.admin')}`" />

    <PortalLayout portal="admin" :title="t('portal.admin')" :links="links">
        <template #header>
            <div class="min-w-0">
                <Link :href="route('admin.site.index')" class="inline-flex items-center gap-1 text-xs font-semibold uppercase tracking-[0.14em] text-gold-muted transition hover:text-navy rtl:tracking-normal">
                    <span aria-hidden="true" class="inline-block rtl:rotate-180">←</span>
                    {{ t('portal.site') }}
                </Link>
                <h2 class="mt-1 font-display text-3xl font-semibold tracking-tight text-navy sm:text-4xl">{{ t('admin.wording.title') }}</h2>
                <p class="mt-2 max-w-2xl text-sm leading-relaxed text-navy-muted">{{ t('admin.wording.lead') }}</p>
            </div>
        </template>

        <div class="space-y-5 px-4 py-8 pb-28 sm:px-6 lg:px-8">
            <div v-if="page.props.flash?.success" class="rounded-xl border border-teal/30 bg-teal-mist px-4 py-3 text-sm text-teal-dark">
                {{ page.props.flash.success }}
            </div>

            <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                <div class="flex flex-wrap gap-2">
                    <button
                        v-for="group in GROUPS"
                        :key="group"
                        type="button"
                        class="rounded-full px-4 py-2 text-sm font-semibold transition"
                        :class="!search && activeGroup === group ? 'bg-navy text-white' : 'bg-navy/[0.05] text-navy hover:bg-navy/10'"
                        @click="activeGroup = group; search = ''"
                    >
                        {{ t(`admin.wording.group.${group}`) }}
                        <span class="ms-1 opacity-60">{{ groupCount(group) }}</span>
                    </button>
                </div>
                <input v-model="search" type="search" class="vx-input lg:max-w-xs" :placeholder="t('admin.wording.search')" />
            </div>

            <p v-if="!visibleEntries.length" class="vx-card px-5 py-10 text-center text-sm text-navy-muted">{{ t('admin.wording.no_results') }}</p>

            <ul v-else class="vx-card divide-y divide-navy/8 overflow-hidden">
                <li v-for="entry in visibleEntries" :key="entry.key" class="p-4 sm:p-5">
                    <div class="mb-2 flex items-center justify-between gap-3">
                        <code class="truncate text-[0.7rem] text-navy-muted" dir="ltr">{{ entry.key }}</code>
                        <button v-if="isCustomized(entry)" type="button" class="shrink-0 text-xs font-semibold text-teal-dark hover:text-navy" @click="restore(entry)">
                            {{ t('admin.wording.restore') }}
                        </button>
                    </div>
                    <div class="grid gap-3 md:grid-cols-2">
                        <textarea v-if="isLong(entry)" v-model="values[entry.key].en" rows="3" dir="ltr" class="vx-input" :placeholder="entry.default_en" />
                        <input v-else v-model="values[entry.key].en" type="text" dir="ltr" class="vx-input" :placeholder="entry.default_en" />
                        <textarea v-if="isLong(entry)" v-model="values[entry.key].ar" rows="3" dir="rtl" class="vx-input" :placeholder="entry.default_ar" />
                        <input v-else v-model="values[entry.key].ar" type="text" dir="rtl" class="vx-input" :placeholder="entry.default_ar" />
                    </div>
                </li>
            </ul>
        </div>

        <!-- Sticky save bar -->
        <div
            v-if="changedKeys.length"
            class="fixed inset-x-0 bottom-0 z-40 border-t border-navy/10 bg-white/95 px-4 py-3 shadow-[0_-8px_24px_rgba(0,0,0,0.08)] backdrop-blur dark:bg-navy/95"
        >
            <div class="mx-auto flex max-w-5xl items-center justify-between gap-4">
                <p class="text-sm font-semibold text-navy">{{ t('admin.wording.unsaved', { count: changedKeys.length }) }}</p>
                <AppButton :disabled="saving" @click="save">{{ t('admin.wording.save') }}</AppButton>
            </div>
        </div>
    </PortalLayout>
</template>
