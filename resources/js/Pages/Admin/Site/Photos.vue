<script setup>
import { askConfirm } from '@/Composables/useConfirm';
import PortalLayout from '@/Layouts/PortalLayout.vue';
import { useAdminLinks } from '@/Composables/useAdminLinks';
import { useLang } from '@/Composables/useLang';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    photos: { type: Array, default: () => [] },
});

const page = usePage();
const { t } = useLang();
const { links } = useAdminLinks();

const GROUPS = ['home', 'tracks', 'about', 'banners', 'auth'];

const groups = computed(() =>
    GROUPS.map((group) => ({ key: group, photos: props.photos.filter((item) => item.group === group) })).filter((group) => group.photos.length),
);

const uploading = ref(null);
const errors = computed(() => page.props.errors || {});

const upload = (slot, event) => {
    const file = event.target.files?.[0];
    event.target.value = '';
    if (!file) {
        return;
    }
    uploading.value = slot;
    router.post(route('admin.site.photos.update', slot), { image: file }, {
        forceFormData: true,
        preserveScroll: true,
        onFinish: () => (uploading.value = null),
    });
};

const reset = async (slot) => {
    if (await askConfirm(t('admin.photos.reset_confirm'), { tone: 'warning' })) {
        router.delete(route('admin.site.photos.reset', slot), { preserveScroll: true });
    }
};
</script>

<template>
    <Head :title="`${t('admin.photos.title')} · ${t('portal.admin')}`" />

    <PortalLayout portal="admin" :title="t('portal.admin')" :links="links">
        <template #header>
            <div class="min-w-0">
                <Link :href="route('admin.site.index')" class="inline-flex items-center gap-1 text-xs font-semibold uppercase tracking-[0.14em] text-gold-muted transition hover:text-navy rtl:tracking-normal">
                    <span aria-hidden="true" class="inline-block rtl:rotate-180">←</span>
                    {{ t('portal.site') }}
                </Link>
                <h2 class="mt-1 font-display text-3xl font-semibold tracking-tight text-navy sm:text-4xl">{{ t('admin.photos.title') }}</h2>
                <p class="mt-2 max-w-2xl text-sm leading-relaxed text-navy-muted">{{ t('admin.photos.lead') }}</p>
            </div>
        </template>

        <div class="space-y-10 px-4 py-8 sm:px-6 lg:px-8">
            <div v-if="page.props.flash?.success" class="rounded-xl border border-teal/30 bg-teal-mist px-4 py-3 text-sm text-teal-dark">
                {{ page.props.flash.success }}
            </div>
            <div v-if="errors.image" class="rounded-xl border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-700">{{ errors.image }}</div>

            <section v-for="group in groups" :key="group.key">
                <h3 class="font-display text-xl font-semibold text-navy">{{ t(`admin.photos.group.${group.key}`) }}</h3>
                <div class="mt-4 grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
                    <article v-for="item in group.photos" :key="item.key" class="vx-card overflow-hidden">
                        <div class="relative aspect-[16/9] overflow-hidden bg-navy/[0.05]">
                            <img :src="item.url" :alt="t(`admin.photos.slot.${item.key}`)" class="h-full w-full object-cover" />
                            <span v-if="item.customized" class="absolute start-3 top-3 rounded-full bg-teal-mist px-2.5 py-0.5 text-[0.65rem] font-semibold text-teal-dark">
                                {{ t('admin.photos.customized') }}
                            </span>
                            <div v-if="uploading === item.key" class="absolute inset-0 flex items-center justify-center bg-navy/50 text-sm font-semibold text-white">
                                {{ t('admin.photos.uploading') }}
                            </div>
                        </div>
                        <div class="flex items-center justify-between gap-3 p-4">
                            <p class="min-w-0 text-sm font-semibold text-navy">{{ t(`admin.photos.slot.${item.key}`) }}</p>
                            <div class="flex shrink-0 gap-2">
                                <button
                                    v-if="item.customized"
                                    type="button"
                                    class="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-navy-muted transition hover:bg-navy/[0.05] hover:text-navy"
                                    @click="reset(item.key)"
                                >
                                    {{ t('admin.photos.reset') }}
                                </button>
                                <label class="cursor-pointer rounded-lg bg-navy px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-navy/85">
                                    {{ t('admin.media.replace') }}
                                    <input type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" :disabled="uploading !== null" @change="upload(item.key, $event)" />
                                </label>
                            </div>
                        </div>
                    </article>
                </div>
            </section>
        </div>
    </PortalLayout>
</template>
