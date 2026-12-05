<script setup>
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    as: {
        type: String,
        default: 'button',
        validator: (value) => ['button', 'a', 'link'].includes(value),
    },
    href: {
        type: String,
        default: null,
    },
    type: {
        type: String,
        default: 'button',
    },
    variant: {
        type: String,
        default: 'solid',
        validator: (value) =>
            ['primary', 'solid', 'outline', 'soft', 'ghost', 'danger', 'danger-ghost', 'banner', 'chip', 'tab'].includes(
                value,
            ),
    },
    size: {
        type: String,
        default: 'md',
        validator: (value) => ['sm', 'md', 'lg'].includes(value),
    },
    active: {
        type: Boolean,
        default: false,
    },
    disabled: {
        type: Boolean,
        default: false,
    },
});

const variantClass = computed(() => {
    const map = {
        primary: 'vx-btn-primary',
        solid: 'vx-btn-solid',
        outline: 'vx-btn-outline',
        soft: 'vx-btn-soft',
        ghost: 'vx-btn-ghost',
        danger: 'vx-btn-danger',
        'danger-ghost': 'vx-btn-danger-ghost',
        banner: 'vx-btn-banner',
        chip: props.active ? 'vx-btn-chip vx-btn-chip-active' : 'vx-btn-chip',
        tab: props.active ? 'vx-btn-tab vx-btn-tab-active' : 'vx-btn-tab',
    };

    return map[props.variant] || map.solid;
});

const sizeClass = computed(() => {
    if (props.variant === 'chip') {
        return '';
    }

    if (props.variant === 'tab' || props.size === 'sm') {
        return 'vx-btn-sm';
    }

    if (props.size === 'lg') {
        return 'vx-btn-lg';
    }

    return '';
});

const classes = computed(() =>
    ['vx-btn', variantClass.value, sizeClass.value].filter(Boolean).join(' ').replace(/\s+/g, ' '),
);

const tag = computed(() => {
    if (props.href && props.as === 'a') {
        return 'a';
    }

    if (props.href || props.as === 'link') {
        return Link;
    }

    return 'button';
});
</script>

<template>
    <component
        :is="tag"
        :href="href || undefined"
        :type="tag === 'button' ? type : undefined"
        :disabled="tag === 'button' ? disabled : undefined"
        :class="classes"
        :aria-disabled="disabled || undefined"
    >
        <slot />
    </component>
</template>
