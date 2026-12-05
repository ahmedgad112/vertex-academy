<script setup>
import { usePage } from '@inertiajs/vue3';

const page = usePage();
</script>

<template>
    <div
        v-if="page.props.flash?.success"
        class="vx-card mb-6 border-vx-accent/40 bg-vx-accent/10 px-4 py-3 text-sm text-vx-ink"
        role="status"
    >
        {{ page.props.flash.success }}
    </div>
</template>
