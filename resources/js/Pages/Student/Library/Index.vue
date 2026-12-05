<script setup>
import FlashMessage from '@/Components/FlashMessage.vue';
import PortalLayout from '@/Layouts/PortalLayout.vue';
import { useLang } from '@/Composables/useLang';
import { useStudentLinks } from '@/Composables/usePortalLinks';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    library: Array,
    pending: Array,
});

const { t } = useLang();
const { links } = useStudentLinks();

const tab = ref('all');

const isPurchased = (course) => course.requires_payment;

const tabs = computed(() => [
    { key: 'all', label: t('student.library.tab_all'), count: props.library.length },
    { key: 'free', label: t('student.library.tab_free'), count: props.library.filter((c) => !isPurchased(c)).length },
    { key: 'purchased', label: t('student.library.tab_purchased'), count: props.library.filter(isPurchased).length },
]);

const visible = computed(() => {
    if (tab.value === 'free') {
        return props.library.filter((course) => !isPurchased(course));
    }

    if (tab.value === 'purchased') {
        return props.library.filter(isPurchased);
    }

    return props.library;
});

const payForm = useForm({});

const continuePayment = (slug) => {
    payForm.post(route('student.courses.pay', slug));
};
</script>

<template>
    <Head :title="t('portal.my_library')" />

    <PortalLayout portal="student" :title="t('portal.student')" :links="links">
        <template #header>
            <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="vx-mono-label">{{ t('student.library.eyebrow') }}</p>
                    <h2 class="mt-1 font-display text-3xl font-semibold text-vx-ink">{{ t('portal.my_library') }}</h2>
                </div>
                <Link :href="route('courses.index')" class="vx-btn vx-btn-outline">
                    {{ t('student.library.find_courses') }}
                </Link>
            </div>
        </template>

        <div class="px-4 py-8 sm:px-6 lg:px-8">
            <FlashMessage />

            <div class="mb-6 flex flex-wrap gap-2">
                <button
                    v-for="item in tabs"
                    :key="item.key"
                    type="button"
                    class="rounded-md px-3 py-1.5 text-xs font-semibold uppercase tracking-[0.14em] transition rtl:tracking-normal"
                    :class="tab === item.key ? 'bg-vx-accent text-vx-accent-ink' : 'border border-vx-line/30 text-vx-ink hover:border-vx-accent'"
                    @click="tab = item.key"
                >
                    {{ item.label }} · {{ item.count }}
                </button>
            </div>

            <section>
                <div v-if="visible.length" class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                    <article v-for="course in visible" :key="course.id" class="vx-card flex flex-col p-5">
                        <div class="flex items-center justify-between gap-2">
                            <span
                                class="rounded-sm px-2 py-1 text-[0.65rem] font-semibold uppercase tracking-[0.12em] rtl:tracking-normal"
                                :class="isPurchased(course) ? 'bg-vx-gold/15 text-vx-gold' : 'bg-vx-accent/10 text-vx-accent'"
                            >
                                {{ isPurchased(course) ? t('student.library.purchased') : t('student.library.free') }}
                            </span>
                            <span class="text-xs text-vx-muted">{{ course.type_label }}</span>
                        </div>

                        <h4 class="mt-3 font-display text-xl font-semibold text-vx-ink">{{ course.title }}</h4>
                        <p class="mt-1 text-xs text-vx-muted">
                            {{ t('course.card.by', { name: course.instructor?.name || t('course.card.faculty') }) }}
                        </p>

                        <div class="mt-4 flex-1">
                            <div class="flex justify-between text-xs text-vx-muted">
                                <span>{{ t('student.library.progress') }}</span>
                                <span>{{ course.enrollment?.progress_percent || 0 }}%</span>
                            </div>
                            <div class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-vx-elevated">
                                <div class="h-full rounded-full bg-vx-accent" :style="{ width: `${course.enrollment?.progress_percent || 0}%` }" />
                            </div>
                        </div>

                        <p class="mt-4 text-xs text-vx-muted">
                            <template v-if="course.enrollment?.unlocked_at">
                                {{ t('student.library.added_on', { date: course.enrollment.unlocked_at }) }}
                            </template>
                            <template v-if="course.enrollment?.amount_paid_label">
                                · {{ t('student.library.paid_amount', { amount: course.enrollment.amount_paid_label }) }}
                            </template>
                        </p>

                        <Link
                            :href="route('student.courses.learn', course.slug)"
                            class="mt-3 inline-block text-xs font-semibold uppercase tracking-[0.12em] text-vx-accent transition hover:text-vx-accent-hover rtl:tracking-normal"
                        >
                            {{ t('student.library.continue') }}
                        </Link>
                    </article>
                </div>
                <p v-else class="vx-card p-6 text-sm text-vx-muted">
                    {{ t('student.library.empty') }}
                    <Link :href="route('courses.index')" class="font-semibold text-vx-accent underline">
                        {{ t('student.dashboard.browse') }}
                    </Link>
                </p>
            </section>

            <section v-if="pending.length" class="mt-10">
                <h3 class="font-display text-2xl font-semibold text-vx-ink">{{ t('student.library.awaiting_payment') }}</h3>
                <div class="mt-4 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                    <article v-for="course in pending" :key="course.id" class="vx-card border-vx-gold/40 p-5">
                        <h4 class="font-display text-xl font-semibold text-vx-ink">{{ course.title }}</h4>
                        <p class="mt-2 text-sm text-vx-muted">{{ course.price_label }}</p>
                        <button
                            type="button"
                            class="vx-btn vx-btn-primary mt-4"
                            :class="{ 'opacity-50': payForm.processing }"
                            :disabled="payForm.processing"
                            @click="continuePayment(course.slug)"
                        >
                            {{ t('student.library.complete_payment') }}
                        </button>
                    </article>
                </div>
            </section>
        </div>
    </PortalLayout>
</template>
