<script setup>
import MarketingLayout from '@/Layouts/MarketingLayout.vue';
import LeaderCard from '@/Components/LeaderCard.vue';
import PageBanner from '@/Components/PageBanner.vue';
import { useLang } from '@/Composables/useLang';
import { photo } from '@/Composables/sitePhotos';
import { Head } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    canLogin: Boolean,
    canRegister: Boolean,
    site: { type: Object, required: true },
});

const { t } = useLang();

const x = computed(() => props.site.texts);

/** Empty placeholders shown until the first advisory member is published. */
const ADVISORY_PLACEHOLDERS = 2;

const leaderLabel = (index) => {
    if (index === 0) {
        return x.value['leadership.founder_label'];
    }
    if (index === 1) {
        return x.value['leadership.ceo_label'];
    }
    return null;
};
</script>

<template>
    <Head :title="t('nav.leadership')" />

    <MarketingLayout :can-login="canLogin" :can-register="canRegister">
        <PageBanner :image="photo('leadership_banner')">
            <div class="max-w-3xl">
                <p class="eyebrow">{{ t('site.leadership.eyebrow') }}</p>
                <h1 class="mt-4 font-display text-4xl font-medium tracking-tight text-vx-ink sm:text-6xl">
                    {{ t('nav.leadership') }}
                </h1>
                <p class="mt-5 max-w-2xl body-copy">{{ t('site.leadership.lead') }}</p>
            </div>
        </PageBanner>

        <!-- Leadership -->
        <section v-if="site.leaders.length" id="leadership" class="py-20 sm:py-24">
            <div class="section-shell space-y-8">
                <div class="mx-auto max-w-5xl">
                    <LeaderCard :person="site.leaders[0]" :label="leaderLabel(0)" featured />
                </div>

                <div v-if="site.leaders.length > 1" class="grid gap-8 lg:grid-cols-2">
                    <LeaderCard
                        v-for="(leader, index) in site.leaders.slice(1)"
                        :key="leader.id"
                        :person="leader"
                        :label="leaderLabel(index + 1)"
                        :media-first="index % 2 === 1"
                    />
                </div>
            </div>
        </section>
        <!-- Advisory board -->
        <section id="advisory" class="border-y border-vx-line/20 bg-vx-band py-20 sm:py-24">
            <div class="section-shell">
                <p class="eyebrow">{{ x['advisory.eyebrow'] }}</p>
                <h2 class="mt-4 max-w-3xl display-title">{{ x['advisory.title'] }}</h2>

                <div v-if="site.advisors.length" class="mt-12 grid gap-8 lg:grid-cols-2">
                    <LeaderCard
                        v-for="(member, index) in site.advisors"
                        :key="member.id"
                        :person="member"
                        :label="x['advisory.title']"
                        :media-first="index % 2 === 1"
                    />
                </div>

                <div v-else class="mt-12 grid gap-8 lg:grid-cols-2">
                    <LeaderCard
                        v-for="slot in ADVISORY_PLACEHOLDERS"
                        :key="slot"
                        :person="{ id: slot, title: x['advisory.placeholder'] }"
                        :label="x['advisory.title']"
                        :media-first="slot % 2 === 0"
                        placeholder
                    />
                </div>
            </div>
        </section>
    </MarketingLayout>
</template>
