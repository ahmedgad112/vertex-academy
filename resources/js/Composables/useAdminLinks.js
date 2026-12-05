import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { useLang } from '@/Composables/useLang';

export function useAdminLinks() {
    const page = usePage();
    const { t } = useLang();

    const permissions = computed(() => page.props.auth?.user?.permissions || []);

    const links = computed(() => {
        const items = [
            { label: t('portal.overview'), href: route('admin.dashboard'), match: 'admin.dashboard', group: 'academy', icon: 'overview' },
            { label: t('portal.courses'), href: route('admin.courses.index'), match: 'admin.courses.*', group: 'academy', icon: 'courses' },
        ];

        if (permissions.value.includes('manage_courses')) {
            items.push({ label: t('portal.batches'), href: route('admin.batches.index'), match: 'admin.batches.*', group: 'academy', icon: 'batches' });
        }

        if (permissions.value.includes('manage_certificates')) {
            items.push({ label: t('portal.certificates'), href: route('admin.certificates.index'), match: 'admin.certificates.*', group: 'academy', icon: 'certificates' });
        }

        if (permissions.value.includes('manage_site_content')) {
            items.push({ label: t('portal.site'), href: route('admin.site.index'), match: 'admin.site.*', group: 'management', icon: 'site' });
        }

        items.push(
            { label: t('portal.users_list'), href: route('admin.users.index'), match: 'admin.users.index', group: 'management', icon: 'users' },
            { label: t('portal.course_applicants'), href: route('admin.users.applicants'), match: 'admin.users.applicants*', group: 'management', icon: 'users' },
            { label: t('portal.roles'), href: route('admin.users.roles.index'), match: 'admin.users.roles.*', group: 'management', icon: 'users' },
        );

        return items;
    });

    return { links };
}
