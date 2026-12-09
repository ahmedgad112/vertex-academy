import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { useLang } from '@/Composables/useLang';

export function useAdminLinks() {
    const page = usePage();
    const { t } = useLang();

    const permissions = computed(() => page.props.auth?.user?.permissions || []);

    const links = computed(() => {
        const items = [
            {
                label: t('portal.overview'),
                href: route('admin.dashboard'),
                match: 'admin.dashboard',
                group: 'overview',
                icon: 'overview',
            },
            {
                label: t('portal.courses'),
                href: route('admin.courses.index'),
                match: 'admin.courses.*',
                group: 'courses',
                icon: 'courses',
            },
        ];

        if (permissions.value.includes('manage_courses')) {
            items.push({
                label: t('portal.batches'),
                href: route('admin.batches.index'),
                match: 'admin.batches.*',
                group: 'courses',
                icon: 'batches',
            });
        }

        if (permissions.value.includes('manage_certificates')) {
            items.push({
                label: t('portal.certificates'),
                href: route('admin.certificates.index'),
                match: 'admin.certificates.*',
                group: 'courses',
                icon: 'certificates',
            });
        }

        if (permissions.value.includes('view_reports')) {
            items.push({
                label: t('portal.finances'),
                href: route('admin.finances.index'),
                match: 'admin.finances.*',
                group: 'finances',
                icon: 'finances',
            });

            items.push({
                label: t('portal.reports'),
                href: route('admin.reports.index'),
                match: 'admin.reports.*',
                group: 'reports',
                icon: 'reports',
            });
        }

        items.push(
            {
                label: t('portal.users_list'),
                href: route('admin.users.index'),
                match: 'admin.users.index',
                group: 'users',
                icon: 'users',
            },
            {
                label: t('portal.learners'),
                href: route('admin.learners.index'),
                match: 'admin.learners.*',
                group: 'users',
                icon: 'learners',
            },
            {
                label: t('portal.course_applicants'),
                href: route('admin.users.applicants'),
                match: 'admin.users.applicants*',
                group: 'users',
                icon: 'requests',
            },
            {
                label: t('portal.roles'),
                href: route('admin.roles.index'),
                match: 'admin.roles.*',
                group: 'users',
                icon: 'roles',
            },
        );

        if (permissions.value.includes('update_users')) {
            items.push(
                {
                    label: t('admin.instructor_requests.nav'),
                    href: route('admin.instructor-requests.index'),
                    match: 'admin.instructor-requests.*',
                    group: 'users',
                    icon: 'instructor',
                    badge: page.props.pendingInstructorRequests || null,
                },
                {
                    label: t('admin.job_titles.title'),
                    href: route('admin.job-titles.index'),
                    match: 'admin.job-titles.*',
                    group: 'users',
                    icon: 'jobs',
                },
                {
                    label: t('admin.emails.nav'),
                    href: route('admin.emails.index'),
                    match: 'admin.emails.*',
                    group: 'users',
                    icon: 'mail',
                },
                {
                    label: t('admin.messages.nav'),
                    href: route('admin.messages.index'),
                    match: 'admin.messages.*',
                    group: 'users',
                    icon: 'inbox',
                    badge: page.props.unreadContactMessages || null,
                },
            );
        }

        if (permissions.value.includes('manage_site_content')) {
            items.push({
                label: t('portal.site'),
                href: route('admin.site.index'),
                match: 'admin.site.*',
                group: 'content',
                icon: 'site',
            });

            items.push({
                label: t('admin.schools.title'),
                href: route('admin.schools.index'),
                match: ['admin.schools.*', 'admin.programs.*'],
                group: 'content',
                icon: 'schools',
            });

            items.push({
                label: t('portal.activity_logs'),
                href: route('admin.activity-logs.index'),
                match: 'admin.activity-logs.*',
                group: 'activity',
                icon: 'activity',
            });

            items.push({
                label: t('admin.mail_log.nav'),
                href: route('admin.mail-log.index'),
                match: 'admin.mail-log.*',
                group: 'activity',
                icon: 'mail',
            });
        }

        return items;
    });

    return { links };
}
