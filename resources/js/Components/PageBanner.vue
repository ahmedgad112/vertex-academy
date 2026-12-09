<script setup>
defineProps({
    image: { type: String, required: true },
});
</script>

<template>
    <section class="relative isolate overflow-hidden border-b border-vx-line/20 bg-vx-bg">
        <img :src="image" alt="" class="absolute inset-0 -z-20 h-full w-full object-cover" />
        <div
            class="absolute inset-0 -z-10 bg-gradient-to-r from-vx-bg via-vx-bg/85 to-vx-bg/35 rtl:bg-gradient-to-l"
            aria-hidden="true"
        />
        <span
            class="pointer-events-none absolute -bottom-10 -top-10 end-[14%] hidden w-5 -skew-x-[14deg] bg-vx-primary lg:block rtl:skew-x-[14deg]"
            aria-hidden="true"
        />
        <span
            class="pointer-events-none absolute -bottom-10 -top-10 end-[11%] hidden w-2 -skew-x-[14deg] bg-vx-ink/30 lg:block rtl:skew-x-[14deg]"
            aria-hidden="true"
        />

        <div class="section-shell relative py-20 sm:py-28">
            <slot />
        </div>
    </section>
</template>
