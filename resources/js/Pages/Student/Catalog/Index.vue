<script setup>
import CourseCard from '@/Components/CourseCard.vue';
import PortalLayout from '@/Layouts/PortalLayout.vue';
import { useLang } from '@/Composables/useLang';
import { useStudentLinks } from '@/Composables/usePortalLinks';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    courses: Object,
    filters: Object,
    types: Array,
});

const { t } = useLang();
const { links } = useStudentLinks();

const search = ref(props.filters.q || '');

const applyFilters = (overrides = {}) => {
    const next = { type: props.filters.type, q: search.value, ...overrides };

    router.get(
        route('student.courses.index'),
        { type: next.type || undefined, q: next.q || undefined },
        { preserveState: true, replace: true },
    );
};
</script>

<template>
    <Head :title="t('portal.browse_courses')" />

    <PortalLayout portal="student" :title="t('portal.student')" :links="links">
        <template #header>
            <div>
                <p class="vx-mono-label">{{ t('student.dashboard.catalog') }}</p>
                <h2 class="mt-1 font-display text-3xl font-semibold text-vx-ink">{{ t('portal.browse_courses') }}</h2>
            </div>
        </template>

        <div class="px-4 py-8 sm:px-6 lg:px-8">
            <div class="mb-6 flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div class="flex flex-wrap gap-2">
                    <button
                        type="button"
                        class="rounded-md px-3 py-1.5 text-xs font-semibold uppercase tracking-[0.14em] transition rtl:tracking-normal"
                        :class="!filters.type ? 'bg-vx-accent text-vx-accent-ink' : 'border border-vx-line/30 text-vx-ink hover:border-vx-accent'"
                        @click="applyFilters({ type: null })"
                    >
                        {{ t('student.catalog.all') }}
                    </button>
                    <button
                        v-for="type in types"
                        :key="type.value"
                        type="button"
                        class="rounded-md px-3 py-1.5 text-xs font-semibold uppercase tracking-[0.14em] transition rtl:tracking-normal"
                        :class="filters.type === type.value ? 'bg-vx-accent text-vx-accent-ink' : 'border border-vx-line/30 text-vx-ink hover:border-vx-accent'"
                        @click="applyFilters({ type: type.value })"
                    >
                        {{ type.label }}
                    </button>
                </div>

                <form class="flex w-full gap-2 lg:w-96" @submit.prevent="applyFilters()">
                    <input v-model="search" type="search" class="vx-input" :placeholder="t('student.catalog.search_ph')" />
                    <button type="submit" class="vx-btn vx-btn-outline shrink-0">{{ t('student.catalog.search') }}</button>
                </form>
            </div>

            <div v-if="courses.data.length" class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                <CourseCard v-for="course in courses.data" :key="course.id" :course="course" />
            </div>
            <p v-else class="vx-card p-6 text-sm text-vx-muted">{{ t('student.catalog.empty') }}</p>

            <nav v-if="courses.last_page > 1" class="mt-8 flex items-center justify-between text-sm">
                <Link
                    v-if="courses.prev_page_url"
                    :href="courses.prev_page_url"
                    class="vx-btn vx-btn-outline"
                    preserve-scroll
                >
                    {{ t('student.catalog.previous') }}
                </Link>
                <span v-else />
                <span class="text-vx-muted">{{ courses.current_page }} / {{ courses.last_page }}</span>
                <Link
                    v-if="courses.next_page_url"
                    :href="courses.next_page_url"
                    class="vx-btn vx-btn-outline"
                    preserve-scroll
                >
                    {{ t('student.catalog.next') }}
                </Link>
                <span v-else />
            </nav>
        </div>
    </PortalLayout>
</template>
