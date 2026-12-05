<script setup>
defineProps({
    type: {
        type: String,
        default: 'submit',
    },
    disabled: {
        type: Boolean,
        default: false,
    },
});
</script>

<template>
    <button :type="type" class="vx-btn vx-btn-primary" :disabled="disabled">
        <slot />
    </button>
</template>
