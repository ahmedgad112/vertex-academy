import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { useLang } from '@/Composables/useLang';

/**
 * The admin side menu. Every page has its own permission (set per role on the Roles page),
 * and a link only shows when the signed-in user has it.
 */
export function useAdminLinks() {
    const page = usePage();
    const { t } = useLang();

    const permissions = computed(() => page.props.auth?.user?.permissions || []);

    const links = computed(() => {
        const catalogue = [
            // 1. Overview
            { permission: null, label: t('portal.overview'), route: 'admin.dashboard', match: 'admin.dashboard', group: 'overview', icon: 'overview' },

            // 2. Courses
            { permission: 'manage_courses', label: t('portal.courses'), route: 'admin.courses.index', match: 'admin.courses.*', group: 'courses', icon: 'courses' },
            { permission: 'manage_batches', label: t('portal.batches'), route: 'admin.batches.index', match: 'admin.batches.*', group: 'courses', icon: 'batches' },
            { permission: 'manage_certificates', label: t('portal.certificates'), route: 'admin.certificates.index', match: 'admin.certificates.*', group: 'courses', icon: 'certificates' },

            // 3. People
            { permission: 'view_learners', label: t('portal.learners'), route: 'admin.learners.index', match: 'admin.learners.*', group: 'users', icon: 'learners' },
            { permission: 'view_applicants', label: t('portal.course_applicants'), route: 'admin.users.applicants', match: 'admin.users.applicants*', group: 'users', icon: 'requests' },
            {
                permission: 'manage_instructor_requests',
                label: t('admin.instructor_requests.nav'),
                route: 'admin.instructor-requests.index',
                match: 'admin.instructor-requests.*',
                group: 'users',
                icon: 'instructor',
                badge: page.props.pendingInstructorRequests || null,
            },
            { permission: 'manage_job_titles', label: t('admin.job_titles.title'), route: 'admin.job-titles.index', match: 'admin.job-titles.*', group: 'users', icon: 'jobs' },

            // 4. Emails & messages
            { permission: 'send_emails', label: t('admin.emails.nav'), route: 'admin.emails.index', match: 'admin.emails.*', group: 'communication', icon: 'mail' },
            {
                permission: 'manage_messages',
                label: t('admin.messages.nav'),
                route: 'admin.messages.index',
                match: 'admin.messages.*',
                group: 'communication',
                icon: 'inbox',
                badge: page.props.unreadContactMessages || null,
            },
            { permission: 'view_mail_log', label: t('admin.mail_log.nav'), route: 'admin.mail-log.index', match: 'admin.mail-log.*', group: 'communication', icon: 'mail' },

            // 5. Money
            { permission: 'view_finances', label: t('portal.finances'), route: 'admin.finances.index', match: 'admin.finances.*', group: 'finances', icon: 'finances' },
            { permission: 'view_reports', label: t('portal.reports'), route: 'admin.reports.index', match: 'admin.reports.*', group: 'reports', icon: 'reports' },

            // 6. Website
            { permission: 'manage_site_content', label: t('portal.site'), route: 'admin.site.index', match: 'admin.site.*', group: 'content', icon: 'site' },
            { permission: 'manage_schools', label: t('admin.schools.title'), route: 'admin.schools.index', match: ['admin.schools.*', 'admin.programs.*'], group: 'content', icon: 'schools' },

            
            // 7. Administration, always last
            { permission: 'view_users', label: t('portal.users_list'), route: 'admin.users.index', match: 'admin.users.index', group: 'administration', icon: 'users' },
            { permission: 'manage_roles', label: t('portal.roles'), route: 'admin.roles.index', match: 'admin.roles.*', group: 'administration', icon: 'roles' },
            { permission: 'view_activity_log', label: t('portal.activity_logs'), route: 'admin.activity-logs.index', match: 'admin.activity-logs.*', group: 'administration', icon: 'activity' },
        ];

        return catalogue
            .filter((item) => item.permission === null || permissions.value.includes(item.permission))
            .map(({ permission, route: routeName, ...item }) => ({ ...item, href: route(routeName) }));
    });

    return { links };
}
