<?php

namespace App\Enums;

enum Permission: string
{
    case AccessAdminPortal = 'access_admin_portal';
    case AccessInstructorPortal = 'access_instructor_portal';
    case AccessStudentPortal = 'access_student_portal';

    case ViewUsers = 'view_users';
    case CreateUsers = 'create_users';
    case UpdateUsers = 'update_users';
    case DeleteUsers = 'delete_users';

    case ManagePrograms = 'manage_programs';
    case ManageCourses = 'manage_courses';
    case ManageEnrollments = 'manage_enrollments';
    case ManageNews = 'manage_news';
    case ManageSchools = 'manage_schools';
    case ManageSiteContent = 'manage_site_content';
    case ViewReports = 'view_reports';
    case ManageCertificates = 'manage_certificates';

    case ViewAssignedPrograms = 'view_assigned_programs';
    case ManageOwnCourses = 'manage_own_courses';
    case ManageOwnSessions = 'manage_own_sessions';
    case ViewAssignedStudents = 'view_assigned_students';

    case ViewOwnEnrollments = 'view_own_enrollments';
    case EnrollInPrograms = 'enroll_in_programs';
    case AccessLibrary = 'access_library';
    case UpdateOwnProfile = 'update_own_profile';

    case ManageBatches = 'manage_batches';
    case ViewFinances = 'view_finances';
    case ManagePayments = 'manage_payments';
    case ViewLearners = 'view_learners';
    case ViewApplicants = 'view_applicants';
    case ManageInstructorRequests = 'manage_instructor_requests';
    case ManageJobTitles = 'manage_job_titles';
    case ManageRoles = 'manage_roles';
    case ImpersonateUsers = 'impersonate_users';
    case SendEmails = 'send_emails';
    case ManageMessages = 'manage_messages';
    case ViewActivityLog = 'view_activity_log';
    case ViewMailLog = 'view_mail_log';

    public function label(): string
    {
        return match ($this) {
            self::AccessAdminPortal => 'Access admin portal',
            self::AccessInstructorPortal => 'Access instructor portal',
            self::AccessStudentPortal => 'Access learner portal',
            self::ViewUsers => 'View users',
            self::CreateUsers => 'Create users',
            self::UpdateUsers => 'Update users',
            self::DeleteUsers => 'Delete users',
            self::ManagePrograms => 'Manage programs',
            self::ManageCourses => 'Manage all courses',
            self::ManageEnrollments => 'Manage enrollments',
            self::ManageNews => 'Manage news',
            self::ManageSchools => 'Manage schools',
            self::ManageSiteContent => 'Manage site content',
            self::ViewReports => 'View reports',
            self::ManageCertificates => 'Generate and publish certificates',
            self::ViewAssignedPrograms => 'View assigned programs',
            self::ManageOwnCourses => 'Manage own courses',
            self::ManageOwnSessions => 'Manage own sessions',
            self::ViewAssignedStudents => 'View assigned learners',
            self::ViewOwnEnrollments => 'View own enrollments',
            self::EnrollInPrograms => 'Enroll in courses',
            self::AccessLibrary => 'Access course library',
            self::UpdateOwnProfile => 'Update own profile',
            self::ManageBatches => 'Manage batches and attendance',
            self::ViewFinances => 'View finances',
            self::ManagePayments => 'Mark enrolments as paid or unpaid',
            self::ViewLearners => 'View learners',
            self::ViewApplicants => 'View course applicants',
            self::ManageInstructorRequests => 'Review instructor requests',
            self::ManageJobTitles => 'Manage job titles',
            self::ManageRoles => 'Manage roles and their permissions',
            self::ImpersonateUsers => 'Sign in as another user',
            self::SendEmails => 'Send emails to users',
            self::ManageMessages => 'Read and reply to contact messages',
            self::ViewActivityLog => 'View the activity log',
            self::ViewMailLog => 'View the email log',
        };
    }

    public function group(): string
    {
        return match ($this) {
            self::AccessAdminPortal,
            self::AccessInstructorPortal,
            self::AccessStudentPortal => 'Portals',
            self::ViewUsers,
            self::CreateUsers,
            self::UpdateUsers,
            self::DeleteUsers,
            self::ViewLearners,
            self::ViewApplicants,
            self::ManageInstructorRequests,
            self::ManageJobTitles,
            self::ManageRoles,
            self::ImpersonateUsers => 'Users',
            self::ManagePrograms,
            self::ManageCourses,
            self::ManageEnrollments,
            self::ManageNews,
            self::ManageSchools,
            self::ManageSiteContent,
            self::ManageCertificates,
            self::ViewReports,
            self::ManageBatches,
            self::ViewFinances,
            self::ManagePayments => 'Academy',
            self::ViewAssignedPrograms,
            self::ManageOwnCourses,
            self::ManageOwnSessions,
            self::ViewAssignedStudents => 'Instructor',
            self::ViewOwnEnrollments,
            self::EnrollInPrograms,
            self::AccessLibrary,
            self::UpdateOwnProfile => 'Learner',
            self::ViewActivityLog,
            self::ViewMailLog => 'Logs',
            self::SendEmails,
            self::ManageMessages => 'Communication',
        };
    }
}
