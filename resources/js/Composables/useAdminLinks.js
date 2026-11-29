import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { useLang } from '@/Composables/useLang';

export function useAdminLinks() {
    const page = usePage();
    const { t } = useLang();

    const permissions = computed(() => page.props.auth?.user?.permissions || []);

    const links = computed(() => {
        const items = [
            { label: t('portal.overview'), href: route('admin.dashboard'), match: 'admin.dashboard' },
            { label: t('portal.courses'), href: route('admin.courses.index'), match: 'admin.courses.*' },
        ];

        if (permissions.value.includes('manage_site_content')) {
            items.push({ label: t('portal.site'), href: route('admin.site.index'), match: 'admin.site.*' });
        }

        items.push(
            { label: t('portal.users'), href: route('admin.users.index'), match: 'admin.users.*' },
            { label: t('portal.profile'), href: route('profile.edit'), match: 'profile.*' },
        );

        return items;
    });

    return { links };
}
