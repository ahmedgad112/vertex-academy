<script setup>
import PortalLayout from '@/Layouts/PortalLayout.vue';
import AppButton from '@/Components/AppButton.vue';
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
    <Head :title="`${t('admin.site.page_texts')} · ${t('portal.admin')}`" />

    <PortalLayout portal="admin" :title="t('portal.admin')" :links="links">
        <template #header>
            <div class="min-w-0">
                <Link
                    :href="route('admin.site.index')"
                    class="inline-flex items-center gap-1 text-xs font-semibold uppercase tracking-[0.14em] text-gold-muted transition hover:text-navy rtl:tracking-normal"
                >
                    <span aria-hidden="true" class="inline-block rtl:rotate-180">←</span>
                    {{ t('portal.site') }}
                </Link>
                <h2 class="mt-1 font-display text-3xl font-semibold tracking-tight text-navy sm:text-4xl">
                    {{ t('admin.site.page_texts') }}
                </h2>
            </div>
        </template>

        <form class="space-y-5 px-4 py-8 sm:px-6 lg:px-8" @submit.prevent="submit">
            <div
                v-if="page.props.flash?.success"
                class="rounded-xl border border-teal/30 bg-teal-mist px-4 py-3 text-sm text-teal-dark"
            >
                {{ page.props.flash.success }}
            </div>

            <section v-for="group in groups" :key="group.group" class="vx-card overflow-hidden">
                <div class="border-b border-navy/8 bg-ivory/70 px-5 py-4 sm:px-6">
                    <h3 class="font-display text-lg font-semibold text-navy">{{ group.group }}</h3>
                </div>

                <div class="space-y-6 p-5 sm:p-6">
                    <div v-for="field in group.fields" :key="field.key">
                        <p class="text-xs font-semibold uppercase tracking-[0.14em] text-navy-muted rtl:tracking-normal">
                            {{ field.label }}
                        </p>
                        <div class="mt-2.5 grid gap-3 md:grid-cols-2">
                            <label class="block">
                                <span class="text-xs font-medium text-navy-muted">English</span>
                                <textarea
                                    v-if="field.multiline"
                                    v-model="form.texts[formKey(field.key)].en"
                                    rows="4"
                                    class="vx-input mt-1"
                                />
                                <input v-else v-model="form.texts[formKey(field.key)].en" type="text" class="vx-input mt-1" />
                            </label>
                            <label class="block">
                                <span class="text-xs font-medium text-navy-muted">العربية</span>
                                <textarea
                                    v-if="field.multiline"
                                    v-model="form.texts[formKey(field.key)].ar"
                                    rows="4"
                                    dir="rtl"
                                    class="vx-input mt-1"
                                />
                                <input
                                    v-else
                                    v-model="form.texts[formKey(field.key)].ar"
                                    type="text"
                                    dir="rtl"
                                    class="vx-input mt-1"
                                />
                            </label>
                        </div>
                    </div>
                </div>
            </section>

            <div class="sticky bottom-0 -mx-4 flex justify-end border-t border-navy/10 bg-white/95 px-4 py-4 backdrop-blur sm:-mx-6 sm:px-6 lg:-mx-8 lg:px-8">
                <AppButton type="submit" :disabled="form.processing">{{ t('admin.site.save_texts') }}</AppButton>
            </div>
        </form>
    </PortalLayout>
</template>
