<script setup>
defineProps({
    type: {
        type: String,
        default: 'button',
    },
});
</script>

<template>
    <button
        :type="type"
        class="inline-flex items-center rounded-md border border-vx-line/30 px-4 py-2 text-sm font-semibold text-vx-ink transition duration-150 ease-in-out hover:border-vx-accent hover:text-vx-accent focus:outline-none focus:ring-2 focus:ring-vx-accent focus:ring-offset-2 focus:ring-offset-vx-bg disabled:opacity-25"
    >
        <slot />
    </button>
</template>
