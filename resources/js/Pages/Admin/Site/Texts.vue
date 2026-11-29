<script setup>
import PortalLayout from '@/Layouts/PortalLayout.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { useAdminLinks } from '@/Composables/useAdminLinks';
import { useLang } from '@/Composables/useLang';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';

const props = defineProps({
    groups: Array,
});

const page = usePage();
const { t } = useLang();
const { links } = useAdminLinks();

const formKey = (key) => key.replaceAll('.', '__');

const initialTexts = {};
props.groups.forEach((group) => {
    group.fields.forEach((field) => {
        initialTexts[formKey(field.key)] = { en: field.value_en ?? '', ar: field.value_ar ?? '' };
    });
});

const form = useForm({ texts: initialTexts });

const submit = () => {
    form.put(route('admin.site.texts.update'), { preserveScroll: true });
};
</script>

<template>
    <Head :title="`Page texts · ${t('portal.admin')}`" />

    <PortalLayout portal="admin" :title="t('portal.admin')" :links="links">
        <template #header>
            <Link :href="route('admin.site.index')" class="eyebrow">
                <span aria-hidden="true" class="inline-block rtl:rotate-180">←</span> {{ t('portal.site') }}
            </Link>
            <h2 class="mt-1 font-display text-3xl font-semibold text-vx-ink">Page texts</h2>
        </template>

        <form class="space-y-8 px-4 py-8 sm:px-6 lg:px-8" @submit.prevent="submit">
            <div v-if="page.props.flash?.success" class="vx-card border-vx-accent/40 px-4 py-3 text-sm text-vx-ink">
                {{ page.props.flash.success }}
            </div>

            <section v-for="group in groups" :key="group.group" class="vx-card p-6">
                <h3 class="border-b border-vx-line/20 pb-3 font-display text-2xl font-medium text-vx-ink">{{ group.group }}</h3>

                <div class="mt-5 space-y-6">
                    <div v-for="field in group.fields" :key="field.key">
                        <p class="vx-mono-label">{{ field.label }}</p>
                        <div class="mt-2 grid gap-3 md:grid-cols-2">
                            <label class="block">
                                <span class="text-xs text-vx-muted">English</span>
                                <textarea
                                    v-if="field.multiline"
                                    v-model="form.texts[formKey(field.key)].en"
                                    rows="4"
                                    class="vx-input mt-1"
                                />
                                <input v-else v-model="form.texts[formKey(field.key)].en" type="text" class="vx-input mt-1" />
                            </label>
                            <label class="block">
                                <span class="text-xs text-vx-muted">العربية</span>
                                <textarea
                                    v-if="field.multiline"
                                    v-model="form.texts[formKey(field.key)].ar"
                                    rows="4"
                                    dir="rtl"
                                    class="vx-input mt-1"
                                />
                                <input v-else v-model="form.texts[formKey(field.key)].ar" type="text" dir="rtl" class="vx-input mt-1" />
                            </label>
                        </div>
                    </div>
                </div>
            </section>

            <div class="sticky bottom-0 -mx-4 flex justify-end border-t border-vx-line/20 bg-vx-bg/95 px-4 py-4 backdrop-blur sm:-mx-6 sm:px-6 lg:-mx-8 lg:px-8">
                <PrimaryButton :disabled="form.processing">Save texts</PrimaryButton>
            </div>
        </form>
    </PortalLayout>
</template>
