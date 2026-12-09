<script setup>
import { nextTick, onMounted, ref, watch } from 'vue';

/**
 * One box per digit for one-time codes. Accepts typing, backspace and pasting the whole code.
 */
const props = defineProps({
    modelValue: { type: String, default: '' },
    length: { type: Number, default: 6 },
    autofocus: { type: Boolean, default: true },
    invalid: { type: Boolean, default: false },
});

const emit = defineEmits(['update:modelValue', 'complete']);

const digits = ref(Array.from({ length: props.length }, (_, index) => props.modelValue[index] || ''));
const boxes = ref([]);

const sync = () => {
    const value = digits.value.join('');
    emit('update:modelValue', value);
    if (value.length === props.length && !digits.value.includes('')) {
        emit('complete', value);
    }
};

watch(
    () => props.modelValue,
    (value) => {
        if (value !== digits.value.join('')) {
            digits.value = Array.from({ length: props.length }, (_, index) => value?.[index] || '');
        }
    },
);

const focusBox = (index) => nextTick(() => boxes.value[Math.max(0, Math.min(index, props.length - 1))]?.focus());

const fill = (start, text) => {
    const clean = text.replace(/\D/g, '').slice(0, props.length - start);
    [...clean].forEach((digit, offset) => {
        digits.value[start + offset] = digit;
    });
    sync();
    focusBox(start + clean.length);
};

const onInput = (index, event) => {
    const value = event.target.value;
    digits.value[index] = '';
    if (value) {
        fill(index, value);
    } else {
        sync();
    }
    event.target.value = digits.value[index];
};

const onKeydown = (index, event) => {
    if (event.key === 'Backspace' && !digits.value[index] && index > 0) {
        digits.value[index - 1] = '';
        sync();
        focusBox(index - 1);
        event.preventDefault();
    } else if (event.key === 'ArrowLeft') {
        focusBox(index - 1);
    } else if (event.key === 'ArrowRight') {
        focusBox(index + 1);
    }
};

const onPaste = (index, event) => {
    event.preventDefault();
    fill(index, event.clipboardData?.getData('text') || '');
};

onMounted(() => {
    if (props.autofocus) {
        focusBox(0);
    }
});
</script>

<template>
    <div class="flex justify-center gap-2 sm:gap-3" dir="ltr">
        <input
            v-for="(digit, index) in digits"
            :key="index"
            :ref="(element) => (boxes[index] = element)"
            :value="digit"
            type="text"
            inputmode="numeric"
            :autocomplete="index === 0 ? 'one-time-code' : 'off'"
            maxlength="6"
            class="vx-input h-12 w-11 px-0 text-center font-mono text-xl font-semibold sm:h-14 sm:w-12"
            :class="invalid ? 'border-rose-500/70' : ''"
            :aria-label="`${index + 1}`"
            @input="onInput(index, $event)"
            @keydown="onKeydown(index, $event)"
            @paste="onPaste(index, $event)"
            @focus="$event.target.select()"
        />
    </div>
</template>
