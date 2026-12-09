<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    paginator: { type: Object, required: true },
    label: { type: String, default: 'Pages' },
});
</script>

<template>
    <nav v-if="paginator.last_page > 1" class="flex flex-wrap items-center justify-center gap-1.5" :aria-label="label">
        <template v-for="(link, index) in paginator.links" :key="index">
            <Link
                v-if="link.url"
                :href="link.url"
                preserve-scroll
                class="min-w-9 rounded-lg border px-3 py-1.5 text-center text-sm transition"
                :class="link.active ? 'border-teal bg-teal text-white' : 'border-navy/15 text-navy hover:border-teal/60'"
            >
                <span v-if="index === 0" class="rtl:inline-block rtl:rotate-180">‹</span>
                <span v-else-if="index === paginator.links.length - 1" class="rtl:inline-block rtl:rotate-180">›</span>
                <span v-else>{{ link.label }}</span>
            </Link>
            <span v-else-if="link.label === '...'" class="px-2 text-navy-muted">…</span>
        </template>
    </nav>
</template>
